<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\AcquisitionRequestRequest;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\User;
use App\Services\MaquettePropertyResolver;
use App\Services\PropertyStatusSyncManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcquisitionRequestController extends Controller
{
    /**
     * Display the dedicated acquisition / reservation form for a property.
     */
    public function create(
        Request $request,
        string $reference,
        MaquettePropertyResolver $resolver
    ): View|RedirectResponse {
        $user = $request->user();

        abort_unless($user !== null, 401);

        abort_unless(
            (bool) $user->status,
            403,
            'Votre compte est désactivé.'
        );

        if (! $user->hasRole('Client') && ! $user->hasRole('Super Administrateur') && ! $user->hasRole('Agent')) {
            $user->assignRole('Client');
        }

        /*
        |--------------------------------------------------------------------------
        | Resolve apartment using the exact same verification codes
        |--------------------------------------------------------------------------
        */
        $resolved = $resolver->resolve($reference);

        $property = $resolved['property'];

        if ($property->propertyStatus?->code !== 'available') {
            return redirect()
                ->route('public.properties.show', ['reference' => $property->reference])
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
        ]);
    }

    /**
     * Store an authenticated client's purchase/reservation request.
     */
    public function store(
        AcquisitionRequestRequest $request,
        string $apartmentId,
        MaquettePropertyResolver $resolver
    ): RedirectResponse {

        $user = $request->user();

        abort_unless(
            $user && (bool) $user->status,
            403,
            'Accès réservé aux utilisateurs actifs.'
        );

        if (! $user->hasRole('Client')) {
            $user->assignRole('Client');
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

        $resolved = $resolver->resolve($apartmentId);

        $property = $resolved['property'];
        $project = $resolved['project'];

        /*
        |--------------------------------------------------------------------------
        | Assign to a commercial linked to the project
        |--------------------------------------------------------------------------
        */

        $assignedTo = $project->agents()
            ->orderBy('users.id')
            ->value('users.id');

        /*
        |--------------------------------------------------------------------------
        | Save everything atomically
        |--------------------------------------------------------------------------
        */

        $statusSync = null;

        $inquiry = DB::transaction(function () use (
            $data,
            $user,
            $property,
            $project,
            $assignedTo,
            $resolved,
            $apartmentId,
            $request,
            &$statusSync
        ) {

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

            if (! $lockedUser->hasRole('Client')) {
                $lockedUser->assignRole('Client');
            }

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

            $details = [

                'account' => [
                    'user_id' => $lockedUser->id,
                    'email' => $lockedUser->email,
                ],

                'requester' => [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'country_of_residence' => $data['country_of_residence'] ?? null,
                    'city' => $data['city'] ?? null,
                    'address' => $data['address'] ?? null,
                ],

                'client_linkage' => $clientLinkage,

                'buyer' => [
                    'type' => $data['buyer_type'],
                    'company_name' => $data['company_name'] ?? null,
                    'representative_name' => $data['representative_name'] ?? null,
                    'representative_function' => $data['representative_function'] ?? null,
                ],

                'financing' => [
                    'mode' => $data['financing_mode'],
                    'status' => $data['financing_status'] ?? null,
                    'bank_name' => $data['bank_name'] ?? null,
                    'estimated_budget' => $data['estimated_budget'] ?? null,
                    'personal_contribution' => $data['personal_contribution'] ?? null,
                    'estimated_credit' => $data['estimated_credit'] ?? null,
                ],

                'acquisition' => [
                    'type' => $data['acquisition_type'],
                    'timeline' => $data['acquisition_timeline'],
                ],

                'co_acquirer' => !empty($data['has_co_acquirer'])
                    ? ($data['co_acquirer'] ?? null)
                    : null,

                'contact' => [
                    'preferred_method' => $data['preferred_contact_method'],
                    'preferred_time' => $data['preferred_contact_time'] ?? 'anytime',
                ],

                'consent' => [
                    'privacy' => true,
                    'privacy_recorded_at' => now()->toIso8601String(),
                    'marketing' => (bool) ($data['marketing_consent'] ?? false),
                ],

                'source' => 'Maquette',

                'maquette' => $resolved['maquetteViewData'],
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

            /*
            |--------------------------------------------------------------------------
            | Update property status to reserved in CRM and sync to Maquette
            |--------------------------------------------------------------------------
            */
            if (in_array($data['acquisition_type'], ['purchase', 'reservation'], true)) {
                $reservedStatus = PropertyStatus::query()
                    ->where('code', 'reserved')
                    ->first();

                if ($reservedStatus && (int) $availableProperty->property_status_id !== (int) $reservedStatus->id) {
                    $oldStatus = $availableProperty->propertyStatus;

                    $updateData = [
                        'property_status_id' => $reservedStatus->id,
                    ];
                    if (blank($availableProperty->maquette_reference)) {
                        $updateData['maquette_reference'] = $apartmentId;
                        $availableProperty->maquette_reference = $apartmentId;
                    }

                    $availableProperty->update($updateData);

                    $statusSync = app(PropertyStatusSyncManager::class)->record(
                        $availableProperty,
                        $oldStatus,
                        $reservedStatus,
                        $lockedUser->id,
                        $request->ip()
                    );
                }
            }

            return $inquiry;
        });

        /*
        |--------------------------------------------------------------------------
        | Dispatch status synchronization to Maquette (sets ETAT to 'R')
        |--------------------------------------------------------------------------
        */
        if ($statusSync !== null && $statusSync->status === 'pending') {
            try {
                app(PropertyStatusSyncManager::class)->dispatch($statusSync);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Confirmation
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('public.properties.show', [
                'reference' => $property->reference,
            ])
            ->with(
                'success',
                'Votre demande '.$inquiry->reference.' a été envoyée avec succès. Notre équipe commerciale vous contactera.'
            );
    }
}
