<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $campaign = $this->route('campaign');
        $id = $campaign instanceof Campaign ? $campaign->id : $campaign;

        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(array_keys(Campaign::$types))],
            'channel' => ['required', Rule::in(array_keys(Campaign::$channels))],
            'budget' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Campaign::$statuses))],
            'target_audience' => ['nullable', 'string', 'max:255'],
            'landing_url' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la campagne est obligatoire.',
            'type.required' => 'Le type de campagne est obligatoire.',
            'type.in' => 'Le type sélectionné est invalide.',
            'channel.required' => 'Le canal est obligatoire.',
            'channel.in' => 'Le canal sélectionné est invalide.',
            'budget.required' => 'Le budget est obligatoire.',
            'budget.numeric' => 'Le budget doit être un montant valide.',
            'budget.min' => 'Le budget ne peut pas être négatif.',
            'end_date.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'status.required' => 'Le statut est obligatoire.',
            'status.in' => 'Le statut sélectionné est invalide.',
            'landing_url.url' => 'L\'URL de destination doit être une URL valide.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'description' => 'description',
            'type' => 'type',
            'channel' => 'canal',
            'budget' => 'budget',
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
            'status' => 'statut',
            'target_audience' => 'audience cible',
            'landing_url' => 'URL de destination',
        ];
    }
}
