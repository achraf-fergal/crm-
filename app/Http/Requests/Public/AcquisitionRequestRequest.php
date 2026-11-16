<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcquisitionRequestRequest extends FormRequest
{
    /**
     * Seuls les clients authentifiés peuvent envoyer
     * une demande d'achat ou de réservation.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('Client')
            && (bool) $user->status;
    }

    /**
     * Validation des informations du formulaire.
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Type de demande
            |--------------------------------------------------------------------------
            */

            'acquisition_type' => [
                'required',
                Rule::in(['purchase', 'reservation']),
            ],

            /*
            |--------------------------------------------------------------------------
            | Informations personnelles
            |--------------------------------------------------------------------------
            */
            'financing_status' => [
    'nullable',
    Rule::in([
        'not_started',
        'in_progress',
        'pre_approved',
    ]),
],
            'first_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'last_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'phone' => [
                'required',
                'string',
                'min:7',
                'max:30',
                'regex:/^[0-9+\s().-]+$/',
            ],

            'country_of_residence' => [
                'nullable',
                'string',
                'max:100',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'address' => [
                'nullable',
                'string',
                'max:500',
            ],

            /*
            |--------------------------------------------------------------------------
            | Profil de l'acquéreur
            |--------------------------------------------------------------------------
            */

            'buyer_type' => [
                'required',
                Rule::in(['individual', 'company']),
            ],

            'company_name' => [
                'nullable',
                'required_if:buyer_type,company',
                'string',
                'max:190',
            ],

            'representative_name' => [
                'nullable',
                'required_if:buyer_type,company',
                'string',
                'max:190',
            ],

            'representative_function' => [
                'nullable',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | Financement
            |--------------------------------------------------------------------------
            */

            'financing_mode' => [
                'required',
                Rule::in([
                    'cash',
                    'bank_credit',
                    'mixed',
                    'undecided',
                ]),
            ],

            'bank_name' => [
                'nullable',
                'string',
                'max:190',
            ],

            'estimated_budget' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],

            'personal_contribution' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],

            'estimated_credit' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],

            /*
            |--------------------------------------------------------------------------
            | Délais du projet
            |--------------------------------------------------------------------------
            */

            'acquisition_timeline' => [
                'required',
                Rule::in([
                    'asap',
                    '1_3_months',
                    '3_6_months',
                    'later',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Préférences de contact
            |--------------------------------------------------------------------------
            */

            'preferred_contact_method' => [
                'required',
                Rule::in([
                    'phone',
                    'email',
                    'whatsapp',
                ]),
            ],

            'preferred_contact_time' => [
                'nullable',
                Rule::in([
                    'morning',
                    'afternoon',
                    'evening',
                    'anytime',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Co-acquéreur
            |--------------------------------------------------------------------------
            */

            'has_co_acquirer' => [
                'nullable',
                'boolean',
            ],

            'co_acquirer' => [
                'nullable',
                'array',
            ],

            'co_acquirer.first_name' => [
                'required_if:has_co_acquirer,1',
                'nullable',
                'string',
                'max:100',
            ],

            'co_acquirer.last_name' => [
                'required_if:has_co_acquirer,1',
                'nullable',
                'string',
                'max:100',
            ],

            'co_acquirer.phone' => [
                'required_if:has_co_acquirer,1',
                'nullable',
                'string',
                'min:7',
                'max:30',
                'regex:/^[0-9+\s().-]+$/',
            ],

            'co_acquirer.email' => [
                'nullable',
                'email',
                'max:190',
            ],

            /*
            |--------------------------------------------------------------------------
            | Message complémentaire
            |--------------------------------------------------------------------------
            */

            'message' => [
                'nullable',
                'string',
                'max:3000',
            ],

            /*
            |--------------------------------------------------------------------------
            | Confidentialité
            |--------------------------------------------------------------------------
            */

            'privacy_consent' => [
                'required',
                'accepted',
            ],

            'marketing_consent' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    /**
     * Messages de validation.
     */
    public function messages(): array
    {
        return [
            'acquisition_type.required' =>
                'Veuillez choisir entre un achat et une réservation.',

            'acquisition_type.in' =>
                'Le type de demande sélectionné est invalide.',

            'first_name.required' =>
                'Veuillez renseigner votre prénom.',

            'last_name.required' =>
                'Veuillez renseigner votre nom.',

            'phone.required' =>
                'Votre numéro de téléphone est obligatoire.',

            'phone.regex' =>
                'Le numéro de téléphone contient des caractères invalides.',

            'buyer_type.required' =>
                'Veuillez sélectionner votre profil d’acquéreur.',

            'company_name.required_if' =>
                'La raison sociale est obligatoire pour une société.',

            'representative_name.required_if' =>
                'Le nom du représentant est obligatoire.',

            'financing_mode.required' =>
                'Veuillez choisir votre mode de financement.',

            'acquisition_timeline.required' =>
                'Veuillez indiquer le délai envisagé pour votre acquisition.',

            'preferred_contact_method.required' =>
                'Veuillez sélectionner votre moyen de contact préféré.',

            'co_acquirer.first_name.required_if' =>
                'Veuillez renseigner le prénom du co-acquéreur.',

            'co_acquirer.last_name.required_if' =>
                'Veuillez renseigner le nom du co-acquéreur.',

            'co_acquirer.phone.required_if' =>
                'Veuillez renseigner le téléphone du co-acquéreur.',

            'privacy_consent.accepted' =>
                'Vous devez accepter la politique de confidentialité pour envoyer votre demande.',
        ];
    }

    /**
     * Noms lisibles des champs.
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'phone' => 'téléphone',
            'city' => 'ville',
            'address' => 'adresse',
            'company_name' => 'raison sociale',
            'representative_name' => 'représentant',
            'estimated_budget' => 'budget estimé',
            'personal_contribution' => 'apport personnel',
            'estimated_credit' => 'montant du crédit',
            'message' => 'message complémentaire',
        ];
    }
}
