<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\InquiryRequest;
use App\Models\Client;
use App\Models\ClientSource;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Property;
use App\Notifications\InquiryReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class InquiryController extends Controller
{
    /**
     * Enregistre une demande provenant du portail public.
     *
     * Crée un prospect dans le CRM si le visiteur n'existe pas déjà,
     * puis conserve la demande originale dans la table inquiries.
     */
    public function store(InquiryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $source = ClientSource::firstOrCreate(
            ['slug' => 'portail-public'],
            ['name' => 'Portail public', 'color' => '#2563EB', 'status' => true, 'sort_order' => 9]
        );

        $property = null;
        $project = null;

        if (! empty($data['property_reference'])) {
            $property = Property::published()
                ->where('reference', $data['property_reference'])
                ->first();
        }

        if (! empty($data['project_reference'])) {
            $project = Project::published()
                ->where('reference', $data['project_reference'])
                ->first();
        }

        $inquiry = null;

        $client = DB::transaction(function () use ($data, $source, $property, $project, &$inquiry) {
            $email = $data['email'] ?? null;

            // Règle de correspondance pour le portail public :
            // - On ne réutilise jamais un client uniquement par téléphone.
            // - Si un email est fourni, on cherche un client par email et on le réutilise.
            // - Sinon, on crée systématiquement un nouveau client pour éviter de mélanger
            //   des personnes distinctes partageant le même numéro (famille, couple...).
            $client = null;
            if ($email) {
                $client = Client::where('email', $email)->first();
            }

            if (! $client) {
                $client = Client::create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'email' => $email,
                    'status' => 'prospect',
                    'client_source_id' => $source->id,
                    'source' => 'public_portal',
                    'assigned_to' => null,
                    'created_by' => null,
                ]);
            }

            if (! $client->reference) {
                $client->update(['reference' => 'CLI-'.str_pad($client->id, 6, '0', STR_PAD_LEFT)]);
            }

            $inquiry = Inquiry::create([
                'client_id' => $client->id,
                'assigned_to' => null,
                'inquiry_type' => $data['inquiry_type'],
                'project_id' => $project?->id,
                'property_id' => $property?->id,
                'subject' => $this->subjectFromType($data['inquiry_type'], $property, $project),
                'message' => $data['message'] ?? null,
                'preferred_date' => $data['preferred_date'] ?? null,
                'preferred_time' => $data['preferred_time'] ?? null,
                'status' => 'new',
            ]);

            return $client;
        });

        // Envoi de la notification en dehors de la transaction pour ne pas annuler
        // la création du Client et de l'Inquiry en cas d'erreur d'envoi d'email.
        if ($inquiry) {
            $inquiry->load('client');

            if ($inquiry->client && $inquiry->client->email) {
                try {
                    $inquiry->client->notify(new InquiryReceived($inquiry));
                } catch (\Throwable $e) {
                    logger()->error('Erreur lors de l\'envoi de la notification InquiryReceived', [
                        'inquiry_id' => $inquiry->id,
                        'client_id' => $inquiry->client_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $redirectRoute = match ($data['inquiry_type']) {
            'visit', 'info_property' => 'public.properties.show',
            'info_project' => 'public.projects.show',
            default => 'public.home',
        };

        $redirectParameters = match ($data['inquiry_type']) {
            'visit', 'info_property' => ['reference' => $property?->reference],
            'info_project' => ['reference' => $project?->reference],
            default => [],
        };

        return redirect()
            ->route($redirectRoute, $redirectParameters)
            ->with('success', 'Votre demande a bien été envoyée. Nous vous contacterons dans les plus brefs délais.');
    }

    private function subjectFromType(string $type, ?Property $property, ?Project $project): string
    {
        return match ($type) {
            'visit' => 'Demande de visite'.($property ? ' — '.$property->title : ''),
            'info_property' => 'Demande d\'informations sur un bien'.($property ? ' — '.$property->title : ''),
            'info_project' => 'Demande d\'informations sur un projet'.($project ? ' — '.$project->label : ''),
            default => 'Demande de contact',
        };
    }
}
