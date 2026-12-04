<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            'reference' => 'nullable|string|max:50|unique:appointments,reference,'.$this->appointment,

            'client_id' => 'required|exists:clients,id',

            'property_id' => [
                'required',
                'exists:properties,id',
                function ($attribute, $value, $fail) {

                    $property = Property::find($value);

                    if (! $property) {
                        return;
                    }

                    $statusCode = $property->propertyStatus?->code;

                    // Vendu -> toujours bloqué
                    if ($statusCode === 'sold') {
                        $fail('Ce bien est déjà vendu. Impossible de planifier une visite.');

                        return;
                    }

                    // Réservé -> bloqué sauf si l'utilisateur a confirmé explicitement
                    if ($statusCode === 'reserved' && ! $this->boolean('confirm_reserved')) {
                        $fail('Ce bien est réservé. Cochez la confirmation pour planifier quand même une visite.');
                    }
                },
            ],

            'user_id' => 'required|exists:users,id',

            'appointment_date' => 'required|date',

            'start_time' => 'required',

            'end_time' => 'nullable|after:start_time',

            'status' => 'required|in:Planifié,Confirmé,Effectué,Annulé,Reporté',

            'notes' => 'nullable|string|max:1000',

            'visit_report' => 'nullable|string|max:3000',

        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            $isAdmin = $user && $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

            // 1. Restriction pour le commercial sur l'agent assigné
            if ($user && ! $isAdmin && $user->hasRole('Commercial')) {
                if ($this->filled('user_id') && (int) $this->input('user_id') !== (int) $user->id) {
                    $validator->errors()->add(
                        'user_id',
                        'Vous ne pouvez pas attribuer ce rendez-vous à un autre agent.'
                    );
                }
            }

            // 2. Vérification que le client appartient au périmètre autorisé
            if ($clientId = $this->input('client_id')) {
                $clientQuery = \App\Models\Client::whereKey($clientId);
                if ($user && ! $isAdmin) {
                    $clientQuery->where(function ($q) use ($user) {
                        $q->where('assigned_to', $user->id)
                            ->orWhere('created_by', $user->id);
                    });
                }
                if (! $clientQuery->exists()) {
                    $validator->errors()->add(
                        'client_id',
                        'Vous ne pouvez pas planifier un rendez-vous pour ce client.'
                    );
                }
            }

            // 3. Vérification de l'accès au bien immobilier pour les non-administrateurs
            if ($propertyId = $this->input('property_id')) {
                if ($user && ! $isAdmin) {
                    $hasPropertyAccess = Property::forUser($user)->where('id', $propertyId)->exists();
                    if (! $hasPropertyAccess) {
                        $validator->errors()->add(
                            'property_id',
                            'Vous n’avez pas accès à ce bien immobilier.'
                        );
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [

            'reference.required' => 'La référence est obligatoire.',
            'reference.unique' => 'Cette référence existe déjà.',

            'client_id.required' => 'Veuillez sélectionner un client.',
            'client_id.exists' => 'Le client sélectionné est invalide.',

            'property_id.required' => 'Veuillez sélectionner un bien.',
            'property_id.exists' => 'Le bien sélectionné est invalide.',

            'user_id.required' => 'Veuillez sélectionner un agent.',
            'user_id.exists' => 'L’agent sélectionné est invalide.',

            'appointment_date.required' => 'La date est obligatoire.',

            'start_time.required' => 'L’heure de début est obligatoire.',

            'end_time.after' => 'L’heure de fin doit être après l’heure de début.',

            'status.required' => 'Le statut est obligatoire.',

        ];
    }
}
