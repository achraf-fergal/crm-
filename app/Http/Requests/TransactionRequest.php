<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,id',

            'property_id' => [
                'required',
                'exists:properties,id',
                function ($attribute, $value, $fail) {
                    $property = Property::find($value);

                    if (! $property) {
                        return;
                    }

                    // Si c'est la transaction courante qui a vendu ce bien, on autorise
                    $currentTransaction = $this->route('transaction');

                    if (
                        $currentTransaction
                        && $currentTransaction->property_id == $property->id
                        && $currentTransaction->status === Transaction::STATUS_VENDU
                    ) {
                        return;
                    }

                    if ($property->propertyStatus && $property->propertyStatus->code === 'sold') {
                        $fail('Ce bien est déjà vendu.');
                    }
                },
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

    public function messages(): array
    {
        return [
            'client_id.required' => 'Veuillez sélectionner un client.',
            'client_id.exists' => 'Le client sélectionné est invalide.',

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
