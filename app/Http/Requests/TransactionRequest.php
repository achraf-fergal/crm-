<?php

namespace App\Http\Requests;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\Client;
use App\Models\Appointment;
use App\Models\Inquiry;
use Illuminate\Foundation\Http\FormRequest;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation.
     * Auto-detect phase_id and project_id if only property_id was supplied (legacy / programmatic tests).
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('property_id') && (! $this->has('project_id') || ! $this->has('phase_id'))) {
            $property = Property::with('phase.project')->find($this->input('property_id'));
            if ($property && $property->phase) {
                $merge = [];
                if (! $this->has('phase_id')) {
                    $merge['phase_id'] = $property->phase_id;
                }
                if (! $this->has('project_id')) {
                    $merge['project_id'] = $property->phase->project_id;
                }
                if (! empty($merge)) {
                    $this->merge($merge);
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,id',

            'project_id' => 'required|exists:projects,id',
            'phase_id' => 'required|exists:phases,id',

            'property_id' => [
                'required',
                'exists:properties,id',
            ],

            'user_id' => 'required|exists:users,id',

            'appointment_id' => 'nullable|exists:appointments,id',
            'inquiry_id' => 'nullable|exists:inquiries,id',
            'payment_method_id' => 'nullable|exists:payment_methods,id',

            'status' => 'required|in:'.implode(',', [
                Transaction::STATUS_PROSPECT,
                Transaction::STATUS_NEGOCIATION,
                Transaction::STATUS_RESERVATION,
                Transaction::STATUS_CONTRAT_SIGNE,
                Transaction::STATUS_PAIEMENT,
                Transaction::STATUS_VENDU,
                Transaction::STATUS_ANNULE,
            ]),

            'sale_price' => 'required|numeric|min:0|max:999999999999.99',
            'reservation_amount' => 'nullable|numeric|min:0|max:999999999999.99',

            'contract_signed_at' => 'nullable|date',
            'payment_completed_at' => 'nullable|date',
            'sold_at' => 'nullable|date',

            'notes' => 'nullable|string|max:5000',
        ];
    }

    /**
     * Custom server-side validation for project, phase, property hierarchy & access.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $projectId = $this->input('project_id');
            $phaseId = $this->input('phase_id');
            $propertyId = $this->input('property_id');
            $user = $this->user();

            // 1. Scoping sur le projet pour les utilisateurs non-administrateurs
            if ($projectId && $user && ! $user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
                $hasProjectAccess = Project::forUser($user)->where('id', $projectId)->exists();
                if (! $hasProjectAccess) {
                    $validator->errors()->add('project_id', "Vous n'avez pas accès à ce projet.");
                }
            }

            // 2. Vérification que la phase appartient au projet
            if ($projectId && $phaseId) {
                $phaseBelongs = Phase::where('id', $phaseId)->where('project_id', $projectId)->exists();
                if (! $phaseBelongs) {
                    $validator->errors()->add('phase_id', 'La tranche sélectionnée n\'appartient pas au projet choisi.');
                }
            }

            // 3. Vérification que le bien appartient à la phase
            if ($phaseId && $propertyId) {
                $propertyBelongs = Property::where('id', $propertyId)->where('phase_id', $phaseId)->exists();
                if (! $propertyBelongs) {
                    $validator->errors()->add('property_id', 'Le bien sélectionné n\'appartient pas à la tranche choisie.');
                }
            }

            // 4. Vérification de disponibilité et conflits de réservation
            if ($propertyId) {
                $property = Property::with('propertyStatus')->find($propertyId);
                if ($property) {
                    $currentTransaction = $this->route('transaction');
                    $isCurrentProperty = $currentTransaction && (int) $currentTransaction->property_id === (int) $property->id;

                    if (! $isCurrentProperty) {
                        $statusCode = $property->propertyStatus?->code;

                        if (in_array($statusCode, ['sold', 'reserved'], true)) {
                            $validator->errors()->add(
                                'property_id',
                                'Ce bien n’est pas disponible pour une nouvelle transaction.'
                            );
                        } elseif ($statusCode !== 'available') {
                            $validator->errors()->add(
                                'property_id',
                                'Ce bien n’est pas disponible.'
                            );
                        } else {
                            $hasActiveConflict = Transaction::where('property_id', $property->id)
                                ->whereIn('status', [
                                    Transaction::STATUS_RESERVATION,
                                    Transaction::STATUS_CONTRAT_SIGNE,
                                    Transaction::STATUS_PAIEMENT,
                                    Transaction::STATUS_VENDU,
                                ])
                                ->when($currentTransaction, fn($q) => $q->where('id', '!=', $currentTransaction->id))
                                ->exists();

                            if ($hasActiveConflict) {
                                $validator->errors()->add('property_id', 'Ce bien fait déjà l\'objet d\'une réservation ou transaction active.');
                            }
                        }
                    }
                }
            }

            // 5. Vérifier que le client appartient au périmètre autorisé.
            if ($clientId = $this->input('client_id')) {
                $clientQuery = Client::whereKey($clientId);

                if (
                    $user
                    && ! $user->hasAnyRole([
                        'Super Administrateur',
                        'Administrateur',
                    ])
                ) {
                    $clientQuery->where(function ($q) use ($user) {
                        $q->where('assigned_to', $user->id)
                          ->orWhere('created_by', $user->id);
                    });
                }

                if (! $clientQuery->exists()) {
                    $validator->errors()->add(
                        'client_id',
                        'Vous ne pouvez pas utiliser ce client.'
                    );
                }
            }

            // 6. Le Commercial ne peut pas attribuer la transaction à un autre agent.
            if (
                $user
                && $user->hasRole('Commercial')
                && (int) $this->input('user_id') !== (int) $user->id
            ) {
                $validator->errors()->add(
                    'user_id',
                    'Vous ne pouvez pas attribuer cette transaction à un autre commercial.'
                );
            }

            // 7. Vérifier la cohérence du rendez-vous.
            if ($appointmentId = $this->input('appointment_id')) {
                $appointment = Appointment::find($appointmentId);

                if (
                    ! $appointment
                    || (int) $appointment->client_id !== (int) $clientId
                ) {
                    $validator->errors()->add(
                        'appointment_id',
                        'Le rendez-vous ne correspond pas au client sélectionné.'
                    );
                } elseif (
                    $appointment->property_id
                    && (int) $appointment->property_id !== (int) $propertyId
                ) {
                    $validator->errors()->add(
                        'appointment_id',
                        'Le rendez-vous ne correspond pas au bien sélectionné.'
                    );
                } elseif (
                    $user
                    && $user->hasRole('Commercial')
                    && (int) $appointment->user_id !== (int) $user->id
                ) {
                    $validator->errors()->add(
                        'appointment_id',
                        'Vous ne pouvez pas utiliser le rendez-vous d’un autre commercial.'
                    );
                }
            }

            // 8. Vérifier la cohérence de l'Inquiry.
            if ($inquiryId = $this->input('inquiry_id')) {
                $inquiry = Inquiry::find($inquiryId);

                if (
                    ! $inquiry
                    || (int) $inquiry->client_id !== (int) $clientId
                    || (int) $inquiry->property_id !== (int) $propertyId
                    || (int) $inquiry->project_id !== (int) $projectId
                ) {
                    $validator->errors()->add(
                        'inquiry_id',
                        'La demande sélectionnée ne correspond pas au client, au projet et au bien.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Veuillez sélectionner un client.',
            'client_id.exists' => 'Le client sélectionné est invalide.',

            'project_id.required' => 'Veuillez sélectionner un projet.',
            'project_id.exists' => 'Le projet sélectionné est invalide.',

            'phase_id.required' => 'Veuillez sélectionner une phase.',
            'phase_id.exists' => 'La tranche sélectionnée est invalide.',

            'property_id.required' => 'Veuillez sélectionner un bien.',
            'property_id.exists' => 'Le bien sélectionné est invalide.',

            'user_id.required' => 'Veuillez sélectionner un agent commercial.',
            'user_id.exists' => 'L\'agent sélectionné est invalide.',

            'appointment_id.exists' => 'Le rendez-vous sélectionné est invalide.',
            'payment_method_id.exists' => 'Le mode de paiement sélectionné est invalide.',

            'status.required' => 'Le statut est obligatoire.',
            'status.in' => 'Le statut sélectionné est invalide.',

            'sale_price.required' => 'Le prix de vente est obligatoire.',
            'sale_price.numeric' => 'Le prix de vente doit être un nombre.',
            'sale_price.min' => 'Le prix de vente doit être positif.',
            'sale_price.max' => 'Le prix de vente ne peut pas dépasser 999 999 999 999,99.',
            'reservation_amount.max' => 'Le montant de réservation ne peut pas dépasser 999 999 999 999,99.',
        ];
    }
}
