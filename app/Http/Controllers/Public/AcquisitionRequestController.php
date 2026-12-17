<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\AcquisitionRequestRequest;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\User;
use App\Services\MaquettePropertyResolver;
use App\Services\PropertyStatusSyncManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AcquisitionRequestController extends Controller
{
    /**
     * Display the dedicated acquisition / reservation form for a property.
     */
    public function create(
        Request $request,
        string $reference,
        MaquettePropertyResolver $resolver,
        ?string $connectionPublicId = null
    ): View|RedirectResponse {
        $user = $request->user();

        abort_unless($user !== null, 401);

        abort_unless(
            (bool) $user->status,
            403,
            'Votre compte est désactivé.'
        );



        $connectionPublicId ??= $request->filled('connection') ? trim((string) $request->query('connection')) : null;
        $projectReference = $request->filled('project') ? trim((string) $request->query('project')) : null;

        $connection = null;
        if ($connectionPublicId !== null && $connectionPublicId !== '') {
            $connection = ProjectApiConnection::where('public_id', $connectionPublicId)->first();
            abort_unless($connection !== null, 404, 'Connexion Maquette introuvable.');
        }

        /*
        |--------------------------------------------------------------------------
        | Resolve apartment using the exact same verification codes
        |--------------------------------------------------------------------------
        */
        $resolved = $connection === null
            ? $this->resolvePublishedCrmProperty($reference, $projectReference)
            : null;

        // A property already published in the CRM is the source of truth for
        // this URL. Loading its request form must not depend on Maquette uptime.
        $resolved ??= $resolver->resolve($reference, false, $connection);

        $property = $resolved['property'];

        if ($property->propertyStatus?->code !== 'available') {
            $redirectParams = ['reference' => $property->reference];
            $activeConnection = $connection ?? $resolved['connection'];
            if ($activeConnection) {
                $redirectParams['connection'] = $activeConnection->public_id;
            } elseif ($resolved['project']) {
                $redirectParams['project'] = $resolved['project']->reference;
            }

            return redirect()
                ->route('public.properties.show', $redirectParams)
                ->with('error', 'Cet appartement n’est plus disponible à la réservation.');
        }

        $project = $resolved['project'];
        $client = $user->client;

        return view('public.acquisition-requests.create', [
            'user' => $user,
            'client' => $client,
            'property' => $property,
            'project' => $project,
            'maquetteData' => $resolved['maquetteViewData'],
            'apartmentId' => $property->reference,
            'connection' => $connection ?? $resolved['connection'],
            'connectionScoped' => $connection !== null,
        ]);
    }

    /**
     * Store an authenticated client's purchase/reservation request.
     */
    public function store(
        AcquisitionRequestRequest $request,
        string $apartmentId,
        MaquettePropertyResolver $resolver,
        ?string $connectionPublicId = null
    ): RedirectResponse {

        $user = $request->user();

        abort_unless(
            $user && (bool) $user->status,
            403,
            'Accès réservé aux utilisateurs actifs.'
        );



        $connectionPublicId ??= $request->filled('connection') ? trim((string) $request->query('connection')) : null;
        $projectReference = $request->filled('project') ? trim((string) $request->query('project')) : null;

        $connection = null;
        if ($connectionPublicId !== null && $connectionPublicId !== '') {
            $connection = ProjectApiConnection::where('public_id', $connectionPublicId)->first();
            abort_unless($connection !== null, 404, 'Connexion Maquette introuvable.');
        }

        $data = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Resolve the apartment again on submission
        |--------------------------------------------------------------------------
        |
        | Never trust property_id or project_id from the browser.
        |
        */

        $resolved = $connection === null
            ? $this->resolvePublishedCrmProperty($apartmentId, $projectReference)
            : null;

        // Re-resolve CRM properties locally on submission as well, so a Maquette
        // outage cannot prevent a request for an already published property.
        $resolved ??= $resolver->resolve($apartmentId, false, $connection);

        $property = $resolved['property'];
        $project = $resolved['project'];
        abort_unless($property->propertyStatus?->code === 'available', 409, "Ce bien n'est plus disponible.");

        /*
        |--------------------------------------------------------------------------
        | Assign to a commercial linked to the project or connection owner
        |--------------------------------------------------------------------------
        */

        $assignedTo = null;
        if ($connection && $connection->created_by && $project->agents()->where('users.id', $connection->created_by)->exists()) {
            $assignedTo = $connection->created_by;
        }

        if (! $assignedTo) {
            $assignedTo = $project->agents()
                ->orderBy('users.id')
                ->value('users.id');
        }

        /*
        |--------------------------------------------------------------------------
        | Save everything atomically
        |--------------------------------------------------------------------------
        */

        $inquiry = DB::transaction(function () use (
            $data,
            $user,
            $property,
            $project,
            $assignedTo,
            $resolved,
            $apartmentId,
            $request
        ) {
            $eligibleProperty = Property::query()
                ->published()
                ->available()
                ->whereKey($property->id)
                ->lockForUpdate()
                ->exists();
            abort_unless($eligibleProperty, 409, "Ce bien n'est plus publie ou disponible.");

            /*
             * Serialize requests from the same account to prevent
             * two simultaneous Client profile creations.
             */
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            abort_unless(
                (bool) $lockedUser->status,
                403,
                'Votre compte ne permet pas cette opération.'
            );



            /*
             * Recheck availability inside the transaction.
             */
            $availableProperty = Property::query()
                ->published()
                ->available()
                ->whereKey($property->id)
                ->with('propertyStatus')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $availableProperty,
                409,
                'Cet appartement n’est plus disponible.'
            );

            /*
            |--------------------------------------------------------------------------
            | Resolve CRM client profile
            |--------------------------------------------------------------------------
            */

            $client = $lockedUser->client()->first();

            $clientLinkage = [
                'status' => null,
                'candidate_references' => [],
            ];

            if ($client) {

                $clientLinkage['status'] = 'existing_linked_profile';

            } else {

                $email = mb_strtolower(
                    trim((string) $lockedUser->email)
                );

                $candidates = collect();

                if ($email !== '') {
                    $candidates = Client::query()
                        ->whereNull('user_id')
                        ->whereNotNull('email')
                        ->whereRaw(
                            'LOWER(TRIM(email)) = ?',
                            [$email]
                        )
                        ->lockForUpdate()
                        ->get();
                }

                /*
                 * Only associate an old CRM profile when the email
                 * is verified and both email and name match uniquely.
                 */

                $exactMatches = $candidates->filter(function ($candidate) use ($data) {
                    return mb_strtolower(trim($candidate->first_name))
                            === mb_strtolower(trim($data['first_name']))
                        && mb_strtolower(trim($candidate->last_name))
                            === mb_strtolower(trim($data['last_name']));
                });

                if (
                    $lockedUser->email_verified_at
                    && $candidates->count() === 1
                    && $exactMatches->count() === 1
                ) {
                    $client = $candidates->first();

                    $client->user()->associate($lockedUser);
                    $client->save();

                    $clientLinkage['status'] = 'matched_verified_profile';

                } elseif ($candidates->isNotEmpty()) {

                    /*
                     * Existing records are possible matches, but
                     * automatic association is not safe.
                     *
                     * Keep the Inquiry client_id null and preserve
                     * the candidate references for CRM review.
                     */

                    $clientLinkage['status'] = 'manual_review';

                    $clientLinkage['candidate_references'] =
                        $candidates->pluck('reference')->filter()->values()->all();

                } else {

                    /*
                     * No existing matching profile:
                     * create one for this authenticated account.
                     */

                    $safeBudget = isset($data['estimated_budget']) && is_numeric($data['estimated_budget'])
                        ? min((float) $data['estimated_budget'], 999999999999.99)
                        : 0;

                    $client = Client::create([
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                        'phone' => $data['phone'],
                        'email' => $lockedUser->email,

                        'budget' => $safeBudget,

                        'property_type_id' => $property->property_type_id,

                        'city' => $data['city'] ?? null,
                        'address' => $data['address'] ?? null,

                        'status' => 'prospect',
                        'is_active' => true,

                        'source' => 'Maquette',
                        'assigned_to' => $assignedTo,
                        'created_by' => $lockedUser->id,
                    ]);

                    $client->update([
                        'reference' => 'CLI-'.str_pad(
                            $client->id,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),
                    ]);

                    /*
                     * user_id is intentionally not mass-assigned.
                     */
                    $client->user()->associate($lockedUser);
                    $client->save();

                    $clientLinkage['status'] = 'created_from_maquette';
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Update an already linked CRM profile
            |--------------------------------------------------------------------------
            */

            if ($client) {

                $client->first_name = $data['first_name'];
                $client->last_name = $data['last_name'];
                $client->phone = $data['phone'];
                $client->email = $lockedUser->email;

                if (array_key_exists('estimated_budget', $data)
                    && $data['estimated_budget'] !== null) {
                    $client->budget = min((float) $data['estimated_budget'], 999999999999.99);
                }

                $client->property_type_id ??= $property->property_type_id;

                $client->city = $data['city'] ?? $client->city;
                $client->address = $data['address'] ?? $client->address;
                $client->assigned_to ??= $assignedTo;

                $client->save();
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare structured acquisition details
            |--------------------------------------------------------------------------
            */

            $customerData = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $lockedUser->email,
                'phone' => $data['phone'],
                'secondary_phone' => $data['secondary_phone'] ?? null,
                'country_of_residence' => $data['country_of_residence'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'communication_language' => $data['communication_language'] ?? 'fr',
                'cin' => $data['cin_number'] ?? null,
            ];

            $isPurchase = $data['acquisition_type'] === 'purchase';
            $isReservation = $data['acquisition_type'] === 'reservation';
            $isCompany = ($data['buyer_type'] ?? '') === 'company';
            $isCreditFinanced = in_array($data['financing_mode'] ?? '', ['bank_credit', 'mixed'], true);
            $isChequeFinanced = ($data['financing_mode'] ?? '') === 'cheque';
            $hasCoAcquirer = !empty($data['has_co_acquirer']);

            /*
            |----------------------------------------------------------------------
            | Upload CIN (recto / verso) et chèque
            |----------------------------------------------------------------------
            */
            $cinRectoPath = $request->hasFile('cin_recto')
            ? $request->file('cin_recto')->store('inquiries/cin', 'private')
            : null;
        
        $cinVersoPath = $request->hasFile('cin_verso')
            ? $request->file('cin_verso')->store('inquiries/cin', 'private')
            : null;
        
        $coCinRectoPath = ($hasCoAcquirer && $request->hasFile('co_cin_recto'))
            ? $request->file('co_cin_recto')->store('inquiries/cin', 'private')
            : null;
        
        $coCinVersoPath = ($hasCoAcquirer && $request->hasFile('co_cin_verso'))
            ? $request->file('co_cin_verso')->store('inquiries/cin', 'private')
            : null;
        
        $chequeImagePath = ($isChequeFinanced && $request->hasFile('cheque_image'))
            ? $request->file('cheque_image')->store('inquiries/cheques', 'private')
            : null;

            $details = [
                'schema_version' => '2.0',
                'acquisition_type' => $data['acquisition_type'],

                'account' => [
                    'user_id' => $lockedUser->id,
                    'email' => $lockedUser->email,
                ],

                'customer' => $customerData,
                'requester' => $customerData,

                'client_linkage' => $clientLinkage,

                'buyer' => [
                    'type' => $data['buyer_type'],
                    'company_name' => $isCompany ? ($data['company_name'] ?? null) : null,
                    'representative_name' => $isCompany ? ($data['representative_name'] ?? null) : null,
                    'representative_function' => $isCompany ? ($data['representative_function'] ?? null) : null,
                ],

                'financing' => [
                    'mode' => $data['financing_mode'],
                    'status' => $isCreditFinanced ? ($data['financing_status'] ?? null) : null,
                    'bank_name' => $isCreditFinanced ? ($data['bank_name'] ?? null) : null,
                    'estimated_budget' => $data['estimated_budget'] ?? null,
                    'personal_contribution' => $isCreditFinanced ? ($data['personal_contribution'] ?? null) : null,
                    'estimated_credit' => $isCreditFinanced ? ($data['estimated_credit'] ?? null) : null,
                    'currency' => 'MAD',
                ],

                'purchase' => $isPurchase ? [
                    'purpose' => $data['purchase_purpose'] ?? null,
                    'purpose_other' => ($data['purchase_purpose'] ?? '') === 'other' ? ($data['purchase_purpose_other'] ?? null) : null,
                    'timeline' => $data['purchase_timeline'] ?? null,
                    'current_property_to_sell' => $data['current_property_to_sell'] ?? null,
                    'needs_financing_assistance' => $data['needs_financing_assistance'] ?? null,
                    'readiness' => $data['purchase_readiness'] ?? null,
                ] : null,

                'reservation' => $isReservation ? [
                    'timeline' => $data['reservation_timeline'] ?? null,
                    'information_requested' => is_array($data['reservation_information_requested'] ?? null)
                        ? array_values($data['reservation_information_requested'])
                        : [],
                    'readiness' => $data['reservation_readiness'] ?? null,
                    'desired_date' => $data['desired_reservation_date'] ?? null,
                    'appointment_requested' => $data['reservation_appointment_requested'] ?? null,
                    'message' => $data['reservation_message'] ?? null,
                ] : null,

                'co_acquirer' => $hasCoAcquirer ? [
                    'first_name' => $data['co_acquirer']['first_name'] ?? null,
                    'last_name' => $data['co_acquirer']['last_name'] ?? null,
                    'phone' => $data['co_acquirer']['phone'] ?? null,
                    'email' => $data['co_acquirer']['email'] ?? null,
                    'consent_declared_by_primary' => true,
                    'declared_at' => now()->toIso8601String(),
                    'consent' => true,
                    'cin_number' => $data['co_cin_number'] ?? null,
                    'cin_recto_path' => $coCinRectoPath,
                    'cin_verso_path' => $coCinVersoPath,
                ] : null,

                'contact' => [
                    'preferred_method' => $data['preferred_contact_method'],
                    'preferred_time' => $data['preferred_contact_time'] ?? 'anytime',
                ],

                'consent' => [
                    'privacy' => true,
                    'privacy_recorded_at' => now()->toIso8601String(),
                    'marketing' => (bool) ($data['marketing_consent'] ?? false),
                    'co_acquirer_declaration' => $hasCoAcquirer,
                    'co_acquirer' => $hasCoAcquirer,
                ],

                'property_snapshot' => [
                    'id' => $property->id,
                    'reference' => $property->reference,
                    'title' => $property->title,
                    'price' => $property->price,
                    'surface' => $property->surface,
                    'project_reference' => $project->reference,
                    'project_name' => data_get($project, 'label') ?: data_get($project, 'name') ?: $project->reference,
                ],

                'source' => 'Maquette',
                'maquette' => $resolved['maquetteViewData'] ?? null,

                /*
                |----------------------------------------------------------------------
                | Pièces d'identité (CIN)
                |----------------------------------------------------------------------
                */
                'identity_documents' => [
                    'cin_number'    => $data['cin_number'] ?? null,
                    'cin_recto'     => $cinRectoPath,
                    'cin_verso'     => $cinVersoPath,
                ],

                /*
                |----------------------------------------------------------------------
                | Chèque (si applicable)
                |----------------------------------------------------------------------
                */
                'cheque_details' => $isChequeFinanced ? [
                    'cheque_image'  => $chequeImagePath,
                    'cheque_number' => $data['cheque_number'] ?? null,
                    'cheque_bank'   => $data['cheque_bank'] ?? null,
                ] : null,
            ];

            /*
            |--------------------------------------------------------------------------
            | Create Inquiry
            |--------------------------------------------------------------------------
            */

            $typeLabel = $data['acquisition_type'] === 'purchase'
                ? "Demande d'achat"
                : 'Demande de réservation';

            $message = trim((string) ($data['message'] ?? ''));

            if ($message === '') {
                $message = $typeLabel.' pour '.$property->reference.'.';
            }

            $inquiry = Inquiry::create([
                'client_id' => $client?->id,
                'assigned_to' => $assignedTo,

                'inquiry_type' => $data['acquisition_type'],

                'project_id' => $project->id,
                'property_id' => $property->id,

                'subject' => $typeLabel.' — '.$property->reference,
                'message' => $message,

                'details' => $details,

                'status' => 'new',
            ]);

            $inquiry->recordActivity(
                'created_from_maquette',
                $typeLabel.' — '.$property->reference,
                $lockedUser->id
            );

            // A purchase/reservation request is only a pending inquiry.
            // The property remains available in CRM and Maquette until a
            // commercial approves it and creates the related transaction.

            return $inquiry;
        });

        /*
        |--------------------------------------------------------------------------
        | Confirmation
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('public.properties.show', [
                'reference' => $property->reference,
                'project' => $project->reference,
            ])
            ->with(
                'success',
                'Votre demande '.$inquiry->reference.' a été envoyée avec succès. Notre équipe commerciale vous contactera.'
            );
    }

    /**
     * Resolve an existing published CRM property without making an API call.
     * Maquette-only identifiers continue through MaquettePropertyResolver.
     *
     * @return array{maquetteViewData:null,property:Property,project:\App\Models\Project,connection:?ProjectApiConnection}|null
     */
    private function resolvePublishedCrmProperty(string $reference, ?string $projectReference = null): ?array
    {
        $query = Property::query()
            ->with(['propertyType', 'propertyStatus', 'phase.project.agents', 'maquetteApiConnection'])
            ->published()
            ->where('reference', $reference);

        if ($projectReference !== null && $projectReference !== '') {
            $query->whereHas('phase.project', fn ($q) => $q->where('projects.reference', $projectReference));
        }

        $matches = $query->limit(2)->get();
        if ($matches->count() > 1) {
            abort(409, 'Reference ambigue : precisez le projet du bien.');
        }

        $property = $matches->first();

        if (! $property) {
            return null;
        }

        $project = $property->phase?->project;
        abort_unless($project, 404, 'Projet immobilier introuvable.');

        return [
            'maquetteViewData' => null,
            'property' => $property,
            'project' => $project,
            'connection' => $property->maquetteApiConnection,
        ];
    }




    public function createForConnection(
        Request $request,
        string $connectionPublicId,
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): View|RedirectResponse {
        return $this->create(
            $request,
            $apartmentId,
            $resolver,
            $connectionPublicId
        );
    }
    
    public function storeForConnection(
        AcquisitionRequestRequest $request,
        string $connectionPublicId,
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): RedirectResponse {
        return $this->store(
            $request,
            $apartmentId,
            $resolver,
            $connectionPublicId
        );
    }




}
