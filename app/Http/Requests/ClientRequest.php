<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules.
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'budget' => 'required|numeric|min:0',

            'property_type_id' => 'nullable|exists:property_types,id',
            'client_source_id' => 'nullable|exists:client_sources,id',
            'campaign_id' => 'nullable|exists:campaigns,id',

            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',

            'status' => 'required|in:prospect,client',
            'is_active' => 'nullable|boolean',

            'source' => 'nullable|string|max:100',
            'last_contact_at' => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',

            'notes' => 'nullable|string',
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'phone' => 'téléphone',
            'email' => 'email',
            'budget' => 'budget',
            'property_type_id' => 'type de bien recherché',
            'client_source_id' => 'source du prospect',
            'campaign_id' => 'campagne marketing',
            'city' => 'ville',
            'address' => 'adresse',
            'status' => 'statut',
            'is_active' => 'activité',
            'source' => 'source',
            'last_contact_at' => 'date du dernier contact',
            'assigned_to' => 'commercial',
            'notes' => 'notes',
        ];
    }
}
