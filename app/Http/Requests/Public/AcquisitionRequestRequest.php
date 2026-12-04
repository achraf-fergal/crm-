<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcquisitionRequestRequest extends FormRequest
{
    /**
     * Seuls les utilisateurs authentifiés et actifs peuvent envoyer
     * une demande d'achat ou de réservation.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && (bool) $user->status;
    }

    /**
     * Validation des informations du formulaire.
     */
    public function rules(): array
    {
        $isPurchase = $this->input('acquisition_type') === 'purchase';
        $isReservation = $this->input('acquisition_type') === 'reservation';
        $hasCoAcquirer = (bool) $this->input('has_co_acquirer');
        $needsCreditStatus = in_array($this->input('financing_mode'), ['bank_credit', 'mixed'], true);
        $isCheque = $this->input('financing_mode') === 'cheque';

        return [
            /*
            |--------------------------------------------------------------------------
            | Type de démarche
            |--------------------------------------------------------------------------
            */
            'acquisition_type' => [
                'required',
                Rule::in(['purchase', 'reservation']),
            ],

            /*
            |--------------------------------------------------------------------------
            | Informations personnelles (Communes)
            |--------------------------------------------------------------------------
            */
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

            'secondary_phone' => [
                'nullable',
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

            'communication_language' => [
                'nullable',
                Rule::in(['fr', 'ar', 'en']),
            ],

            /*
            |--------------------------------------------------------------------------
            | Profil de l'acquéreur (Particulier ou Société)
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
                    'cheque',
                ]),
            ],

            'bank_name' => [
                'nullable',
                'string',
                'max:190',
            ],

            'personal_contribution' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],

            'estimated_credit' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],

            'financing_status' => [
                Rule::requiredIf($needsCreditStatus),
                'nullable',
                Rule::in([
                    'not_started',
                    'in_progress',
                    'pre_approved',
                    'approved',
                ]),
            ],

            'estimated_budget' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],

            /*
            |--------------------------------------------------------------------------
            | Champs spécifiques ACHAT (acquisition_type = purchase)
            |--------------------------------------------------------------------------
            */
            'purchase_purpose' => [
                Rule::requiredIf($isPurchase),
                'nullable',
                Rule::in([
                    'primary_residence',
                    'secondary_residence',
                    'rental_investment',
                    'professional_investment',
                    'other',
                ]),
            ],

            'purchase_purpose_other' => [
                'nullable',
                Rule::requiredIf($isPurchase && $this->input('purchase_purpose') === 'other'),
                'string',
                'max:190',
            ],

            'purchase_timeline' => [
                Rule::requiredIf($isPurchase),
                'nullable',
                Rule::in([
                    'immediately',
                    'within_1_month',
                    '1_3_months',
                    '3_6_months',
                    'over_6_months',
                    'flexible',
                ]),
            ],

            'current_property_to_sell' => [
                Rule::requiredIf($isPurchase),
                'nullable',
                Rule::in(['yes', 'no', 'not_applicable']),
            ],

            'needs_financing_assistance' => [
                Rule::requiredIf($isPurchase),
                'nullable',
                Rule::in(['yes', 'no']),
            ],

            'purchase_readiness' => [
                Rule::requiredIf($isPurchase),
                'nullable',
                Rule::in([
                    'ready_to_proceed',
                    'financing_in_progress',
                    'comparing_options',
                    'needs_advice',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Champs spécifiques RÉSERVATION (acquisition_type = reservation)
            |--------------------------------------------------------------------------
            */
            'reservation_timeline' => [
                Rule::requiredIf($isReservation),
                'nullable',
                Rule::in([
                    'immediately',
                    'within_7_days',
                    'within_30_days',
                    'later',
                    'not_decided',
                ]),
            ],

            'reservation_information_requested' => [
                'nullable',
                'array',
            ],

            'reservation_information_requested.*' => [
                'string',
                Rule::in([
                    'reservation_conditions',
                    'reservation_amount',
                    'payment_modalities',
                    'required_documents',
                    'availability_confirmation',
                ]),
            ],

            'reservation_readiness' => [
                Rule::requiredIf($isReservation),
                'nullable',
                Rule::in([
                    'ready_to_reserve',
                    'needs_reservation_details',
                    'needs_financing_confirmation',
                    'wants_commercial_appointment',
                ]),
            ],

            'desired_reservation_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],

            'reservation_appointment_requested' => [
                Rule::requiredIf($isReservation),
                'nullable',
                Rule::in(['yes', 'no']),
            ],

            'reservation_message' => [
                'nullable',
                'string',
                'max:3000',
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

            'co_acquirer_consent' => [
                'nullable',
                Rule::requiredIf($hasCoAcquirer),
                'accepted_if:has_co_acquirer,1',
            ],

            /*
            |--------------------------------------------------------------------------
            | Pièces d'identité (CIN / CNI)
            |--------------------------------------------------------------------------
            */
            'cin_number' => [
                'required',
                'string',
                'max:30',
            ],

            'cin_recto' => [
                'required',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:5120',
            ],

            'cin_verso' => [
                'required',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:5120',
            ],

            /*
            |--------------------------------------------------------------------------
            | CIN du co-acquéreur (si présent)
            |--------------------------------------------------------------------------
            */
            'co_cin_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'co_cin_recto' => [
                'nullable',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:5120',
            ],

            'co_cin_verso' => [
                'nullable',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:5120',
            ],

            /*
            |--------------------------------------------------------------------------
            | Chèque (si financing_mode === cheque)
            |--------------------------------------------------------------------------
            */
            'cheque_image' => [
                Rule::requiredIf($isCheque),
                'nullable',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:5120',
            ],

            'cheque_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'cheque_bank' => [
                'nullable',
                'string',
                'max:190',
            ],

            /*
            |--------------------------------------------------------------------------
            | Préférences de contact & Message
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

            'message' => [
                'nullable',
                'string',
                'max:3000',
            ],

            /*
            |--------------------------------------------------------------------------
            | Consentement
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
     * Messages de validation personnalisés.
     */
    public function messages(): array
    {
        return [
            'acquisition_type.required' => 'Veuillez choisir entre un achat et une réservation.',
            'acquisition_type.in' => 'Le type de démarche sélectionné est invalide.',

            'first_name.required' => 'Veuillez renseigner votre prénom.',
            'last_name.required' => 'Veuillez renseigner votre nom.',
            'phone.required' => 'Votre numéro de téléphone principal est obligatoire.',
            'phone.regex' => 'Le numéro de téléphone principal contient des caractères invalides.',
            'secondary_phone.regex' => 'Le numéro de téléphone secondaire contient des caractères invalides.',

            'buyer_type.required' => 'Veuillez sélectionner votre profil d’acquéreur.',
            'company_name.required_if' => 'La raison sociale est obligatoire pour une société.',
            'representative_name.required_if' => 'Le nom du représentant est obligatoire.',

            'financing_mode.required' => 'Veuillez choisir votre mode de financement.',
            'financing_status.required' => 'Veuillez préciser l’état d’avancement de vos démarches bancaires.',

            // Achat
            'purchase_purpose.required' => 'Veuillez préciser l’objectif de votre achat.',
            'purchase_purpose_other.required' => 'Veuillez préciser votre objectif d’achat.',
            'purchase_purpose_other.required_if' => 'Veuillez préciser votre objectif d’achat.',
            'purchase_timeline.required' => 'Veuillez indiquer le délai envisagé pour l’achat.',
            'current_property_to_sell.required' => 'Veuillez indiquer si vous avez un bien à vendre.',
            'needs_financing_assistance.required' => 'Veuillez indiquer si vous souhaitez une aide pour le financement.',
            'purchase_readiness.required' => 'Veuillez indiquer l’état d’avancement de votre projet d’achat.',

            // Réservation
            'reservation_timeline.required' => 'Veuillez indiquer l’échéance souhaitée pour votre réservation.',
            'reservation_information_requested.*.in' => 'Une information demandée est invalide.',
            'reservation_readiness.required' => 'Veuillez indiquer votre niveau d’avancement pour la réservation.',
            'desired_reservation_date.date' => 'La date souhaitée est invalide.',
            'desired_reservation_date.after_or_equal' => 'La date souhaitée ne peut pas être dans le passé.',
            'reservation_appointment_requested.required' => 'Veuillez indiquer si vous souhaitez un rendez-vous.',

            // Co-acquéreur
            'co_acquirer.first_name.required_if' => 'Le prénom du co-acquéreur est obligatoire.',
            'co_acquirer.last_name.required_if' => 'Le nom du co-acquéreur est obligatoire.',
            'co_acquirer.phone.required_if' => 'Le téléphone du co-acquéreur est obligatoire.',
            'co_acquirer.phone.regex' => 'Le téléphone du co-acquéreur contient des caractères invalides.',
            'co_acquirer_consent.required' => 'Vous devez confirmer l’accord du co-acquéreur.',
            'co_acquirer_consent.accepted' => 'Vous devez confirmer l’accord du co-acquéreur.',

            // Consentements
            'privacy_consent.required' => 'Vous devez accepter la politique de confidentialité pour envoyer votre demande.',
            'privacy_consent.accepted' => 'Vous devez accepter la politique de confidentialité pour envoyer votre demande.',

            // CIN
            'cin_number.required' => 'Veuillez saisir votre numéro de CIN / CNI.',
            'cin_recto.required'  => 'Veuillez téléverser la face avant (recto) de votre CIN.',
            'cin_recto.mimes'     => 'La CIN (recto) doit être une image JPEG, PNG ou un PDF.',
            'cin_recto.max'       => 'La CIN (recto) ne doit pas dépasser 5 Mo.',
            'cin_verso.required'  => 'Veuillez téléverser la face arrière (verso) de votre CIN.',
            'cin_verso.mimes'     => 'La CIN (verso) doit être une image JPEG, PNG ou un PDF.',
            'cin_verso.max'       => 'La CIN (verso) ne doit pas dépasser 5 Mo.',

            // CIN co-acquéreur
            'co_cin_number.required' => 'Le numéro de CIN du co-acquéreur est obligatoire.',
            'co_cin_recto.required'  => 'Veuillez téléverser la face avant de la CIN du co-acquéreur.',
            'co_cin_verso.required'  => 'Veuillez téléverser la face arrière de la CIN du co-acquéreur.',

            // Chèque
            'cheque_image.required' => 'Veuillez téléverser une photo ou scan du chèque.',
            'cheque_image.mimes'    => 'Le chèque doit être une image JPEG, PNG ou un PDF.',
            'cheque_image.max'      => 'Le chèque ne doit pas dépasser 5 Mo.',
        ];
    }

    /**
     * Noms lisibles des attributs.
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'phone' => 'téléphone principal',
            'secondary_phone' => 'téléphone secondaire',
            'country_of_residence' => 'pays de résidence',
            'city' => 'ville',
            'address' => 'adresse',
            'communication_language' => 'langue de communication',
            'company_name' => 'raison sociale',
            'representative_name' => 'nom du représentant',
            'representative_function' => 'fonction du représentant',
            'financing_mode' => 'mode de financement',
            'estimated_budget' => 'budget estimé',
            'personal_contribution' => 'apport personnel',
            'estimated_credit' => 'montant du crédit',
            'purchase_purpose' => 'objectif de l’achat',
            'purchase_purpose_other' => 'précision de l’objectif',
            'purchase_timeline' => 'délai de concrétisation',
            'current_property_to_sell' => 'bien à vendre',
            'needs_financing_assistance' => 'assistance financière',
            'purchase_readiness' => 'état d’avancement de l’achat',
            'reservation_timeline' => 'délai de réservation',
            'reservation_readiness' => 'état de préparation de la réservation',
            'desired_reservation_date' => 'date souhaitée de réservation',
            'reservation_appointment_requested' => 'demande de rendez-vous',
            'reservation_message' => 'remarques sur la réservation',
            'co_acquirer.first_name' => 'prénom du co-acquéreur',
            'co_acquirer.last_name' => 'nom du co-acquéreur',
            'co_acquirer.phone' => 'téléphone du co-acquéreur',
            'co_acquirer.email' => 'e-mail du co-acquéreur',
            'co_acquirer_consent' => 'accord du co-acquéreur',
            'preferred_contact_method' => 'moyen de contact préféré',
            'preferred_contact_time' => 'créneau horaire préféré',
            'message' => 'message complémentaire',
            'privacy_consent' => 'politique de confidentialité',
            'marketing_consent' => 'offres et actualités',
            'cin_number'   => 'numéro de CIN',
            'cin_recto'    => 'CIN (face avant)',
            'cin_verso'    => 'CIN (face arrière)',
            'co_cin_number' => 'numéro de CIN du co-acquéreur',
            'co_cin_recto' => 'CIN co-acquéreur (face avant)',
            'co_cin_verso' => 'CIN co-acquéreur (face arrière)',
            'cheque_image' => 'photo du chèque',
            'cheque_number' => 'numéro de chèque',
            'cheque_bank'  => 'banque émettrice du chèque',
        ];
    }
}
