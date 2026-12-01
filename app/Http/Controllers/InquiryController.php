<?php

namespace App\Http\Controllers;

use App\Http\Requests\InquiryRequest;
use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\User;
use App\Notifications\InquiryCancelled;
use App\Notifications\InquiryConfirmed;
use App\Notifications\InquiryRescheduled;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class InquiryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:inquiries.view', only: ['index', 'show']),
            new Middleware('permission:inquiries.edit', only: ['update', 'assign', 'confirm', 'proposeDate', 'cancel']),
            new Middleware('permission:inquiries.delete', only: ['destroy']),
        ];
    }


public function downloadAttachment(Inquiry $inquiry, string $key)
{
    $this->authorize('view', $inquiry);

    $paths = [
        'cin_recto' => 'identity_documents.cin_recto',
        'cin_verso' => 'identity_documents.cin_verso',
        'co_cin_recto' => 'co_acquirer.cin_recto_path',
        'co_cin_verso' => 'co_acquirer.cin_verso_path',
        'cheque' => 'cheque_details.cheque_image',
    ];

    abort_unless(array_key_exists($key, $paths), 404);

    $path = data_get(
        $inquiry->details,
        $paths[$key]
    );

    abort_unless(
        is_string($path)
        && str_starts_with($path, 'inquiries/')
        && Storage::disk('private')->exists($path),
        404
    );

    return Storage::disk('private')->download(
        $path,
        basename($path),
        ['X-Content-Type-Options' => 'nosniff']
    );
}
    /**
     * Liste des demandes du portail public.
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $type = $request->type;
        $assigned = $request->assigned_to;

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $inquiries = Inquiry::with(['client', 'project', 'property', 'assignedTo'])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where('assigned_to', $user->id);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($client) use ($search) {
                            $client->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($type, function ($query) use ($type) {
                $query->where('inquiry_type', $type);
            })
            ->when($assigned, function ($query) use ($assigned) {
                $query->where('assigned_to', $assigned);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $users = User::role(['Commercial', 'Administrateur', 'Super Administrateur'])
            ->orderBy('name')
            ->get();

        $statuses = $this->statuses();
        $types = $this->types();

        return view('inquiries.index', compact(
            'inquiries',
            'search',
            'status',
            'type',
            'assigned',
            'users',
            'statuses',
            'types'
        ));
    }

    /**
     * Détail d'une demande.
     */
    public function show(Inquiry $inquiry)
    {
        $this->authorize('view', $inquiry);

        $inquiry->load(['client', 'project', 'property', 'assignedTo']);

        $project = $inquiry->project;

        if (! $project && $inquiry->property?->phase?->project) {
            $project = $inquiry->property->phase->project;
        }

        $users = $project && $project->agents()->exists()
            ? $project->agents()
                ->role(['Commercial', 'Administrateur', 'Super Administrateur'])
                ->orderBy('name')
                ->get()
            : User::role(['Commercial', 'Administrateur', 'Super Administrateur'])
                ->orderBy('name')
                ->get();

        $statuses = $this->statuses();

        return view('inquiries.show', compact('inquiry', 'users', 'statuses'));
    }

    /**
     * Mise à jour d'une demande (affectation, statut, notes).
     *
     * Cette méthode reste disponible pour les mises à jour manuelles simples.
     * Les actions métier (assign, confirm, propose-date, cancel) passent par
     * les méthodes dédiées ci-dessous.
     */
    public function update(InquiryRequest $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        $data = $request->validated();

        $data['processed_at'] = in_array($data['status'] ?? null, ['processed', 'cancelled'])
            ? now()
            : null;

        $inquiry->update($data);

        if ($inquiry->wasChanged('status')) {
            $statuses = $this->statuses();
            $inquiry->recordActivity('status_changed', 'Statut modifié en : '.($statuses[$inquiry->status] ?? $inquiry->status), Auth::id());
        }

        if (array_key_exists('assigned_to', $data) && $inquiry->client) {
            $inquiry->client->update(['assigned_to' => $data['assigned_to']]);
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La demande a été mise à jour.');
    }

    /**
     * Affecter une demande à un commercial.
     */
    public function assign(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeAssigned()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut plus être affectée.');
        }

        $validated = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
        ]);

        $commercial = User::findOrFail($validated['assigned_to']);

        $inquiry->update([
            'assigned_to' => $commercial->id,
            'status' => 'assigned',
        ]);

        if ($inquiry->client) {
            $inquiry->client->update(['assigned_to' => $commercial->id]);
        }

        $inquiry->recordActivity('assigned', 'Affecté à '.$commercial->name, Auth::id());

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La demande a été affectée à '.$commercial->name.'.');
    }

    /**
     * Confirmer la demande et créer automatiquement un rendez-vous.
     */
    public function confirm(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeProcessed()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas être confirmée.');
        }

        if (! $inquiry->assigned_to) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Affectez d\'abord un commercial à cette demande.');
        }

        if (! $inquiry->preferred_date || ! $inquiry->preferred_time) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'La date et l\'heure souhaitées sont nécessaires pour créer un rendez-vous.');
        }

        DB::transaction(function () use ($inquiry) {
            $appointment = Appointment::create([
                'client_id' => $inquiry->client_id,
                'property_id' => $inquiry->property_id,
                'user_id' => $inquiry->assigned_to,
                'appointment_date' => $inquiry->preferred_date,
                'start_time' => $inquiry->preferred_time,
                'status' => 'Confirmé',
                'notes' => $inquiry->message,
            ]);

            $inquiry->update([
                'status' => 'converted',
                'processed_at' => now(),
            ]);

            $inquiry->recordActivity('confirmed', 'Rendez-vous confirmé'.($appointment ? ' : '.$appointment->reference : ''), Auth::id());
        });

        if ($inquiry->client && $inquiry->client->email) {
            $inquiry->client->notify(new InquiryConfirmed($inquiry));
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'Le rendez-vous a été confirmé et créé avec succès.');
    }

    /**
     * Proposer une autre date au client.
     */
    public function proposeDate(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeProcessed()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas recevoir de proposition de date.');
        }

        $validated = $request->validate([
            'proposed_date' => ['required', 'date', 'after_or_equal:today'],
            'proposed_time' => ['required', 'string', 'max:10'],
            'proposed_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $inquiry->update([
            'proposed_date' => $validated['proposed_date'],
            'proposed_time' => $validated['proposed_time'],
            'proposed_message' => $validated['proposed_message'] ?? null,
            'status' => 'reschedule_requested',
        ]);

        $inquiry->recordActivity('proposed_date', 'Nouvelle date proposée : '.$validated['proposed_date'].' à '.substr($validated['proposed_time'], 0, 5), Auth::id());

        if ($inquiry->client && $inquiry->client->email) {
            $inquiry->client->notify(new InquiryRescheduled($inquiry));
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La proposition de nouvelle date a été envoyée au client.');
    }

    /**
     * Annuler / refuser une demande.
     */
    public function cancel(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeCancelled()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas être annulée.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($inquiry, $validated) {
            $inquiry->update([
                'cancellation_reason' => $validated['cancellation_reason'],
                'status' => 'cancelled',
                'processed_at' => now(),
            ]);

            // Si un rendez-vous existe déjà pour cette demande, l'annuler également.
            if ($inquiry->client_id && $inquiry->property_id && $inquiry->preferred_date) {
                Appointment::where('client_id', $inquiry->client_id)
                    ->where('property_id', $inquiry->property_id)
                    ->where('appointment_date', $inquiry->preferred_date)
                    ->where('status', '!=', 'Annulé')
                    ->update(['status' => 'Annulé']);
            }

            $inquiry->recordActivity('cancelled', $validated['cancellation_reason'], Auth::id());
        });

        if ($inquiry->client && $inquiry->client->email) {
            $inquiry->client->notify(new InquiryCancelled($inquiry));
        }

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La demande a été annulée.');
    }

    /**
     * Marquer une demande de type contact/info comme traitée.
     */
    public function markProcessed(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeMarkedProcessed()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas être marquée comme traitée.');
        }

        $notes = $request->input('notes');

        $inquiry->update([
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        $inquiry->recordActivity('marked_processed', $notes, Auth::id());

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La demande a été marquée comme traitée.');
    }

    /**
     * Fermer une demande de type contact/info.
     */
    public function close(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeClosed()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas être fermée.');
        }

        $notes = $request->input('notes');

        $inquiry->update([
            'status' => 'closed',
            'processed_at' => now(),
        ]);

        $inquiry->recordActivity('closed', $notes, Auth::id());

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'La demande a été fermée.');
    }

    /**
     * Répondre à une demande par email.
     */
    public function respondEmail(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeCommunicated()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas recevoir de réponse par email.');
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (! $inquiry->client || ! $inquiry->client->email) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Aucune adresse email disponible pour ce client.');
        }

        try {
            Mail::raw($validated['message'], function ($mail) use ($inquiry, $validated) {
                $mail->to($inquiry->client->email, $inquiry->client->full_name)
                    ->subject($validated['subject']);
            });

            $inquiry->recordActivity('responded_email', $validated['message'], Auth::id());

            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('success', 'La réponse a été envoyée par email.');
        } catch (\Throwable $e) {
            logger()->error('Erreur envoi email réponse Inquiry', [
                'inquiry_id' => $inquiry->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'L\'envoi de l\'email a échoué : '.$e->getMessage());
        }
    }

    /**
     * Enregistrer un appel téléphonique pour une demande.
     */
    public function call(Request $request, Inquiry $inquiry)
    {
        $this->authorize('update', $inquiry);

        if (! $inquiry->canBeCommunicated()) {
            return redirect()
                ->route('inquiries.show', $inquiry)
                ->with('error', 'Cette demande ne peut pas recevoir d\'appel.');
        }

        $notes = $request->input('notes');

        $inquiry->recordActivity('called', $notes, Auth::id());

        return redirect()
            ->route('inquiries.show', $inquiry)
            ->with('success', 'L\'appel a été enregistré.');
    }

    /**
     * Suppression d'une demande.
     */
    public function destroy(Inquiry $inquiry)
    {
        $this->authorize('delete', $inquiry);

        $inquiry->delete();

        return redirect()
            ->route('inquiries.index')
            ->with('success', 'La demande a été supprimée.');
    }

    private function statuses(): array
    {
        return [
            'new' => 'Nouveau',
            'assigned' => 'Affecté',
            'contacted' => 'Contacté',
            'in_progress' => 'En cours',
            'reschedule_requested' => 'Nouvelle date proposée',
            'converted' => 'Converti en rendez-vous',
            'processed' => 'Traité',
            'closed' => 'Fermé',
            'cancelled' => 'Annulé',
        ];
    }

    private function types(): array
    {
        return [
            'contact' => 'Contact',
            'visit' => 'Visite',
            'info_project' => 'Info projet',
            'info_property' => 'Info bien',
            'purchase' => "Demande d'achat",
            'reservation' => 'Demande de réservation',
        ];
    }
}
