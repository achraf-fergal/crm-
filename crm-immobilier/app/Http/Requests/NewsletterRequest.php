<?php

namespace App\Http\Requests;

use App\Models\Newsletter;
use Illuminate\Foundation\Http\FormRequest;

class NewsletterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $newsletter = $this->route('newsletter');
        $id = $newsletter instanceof Newsletter ? $newsletter->id : $newsletter;

        return [
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],

            'filters.audience' => ['nullable', 'string', 'in:all,prospects,clients,interested_apartment,interested_villa,budget_above_2m'],
            'filters.status' => ['nullable', 'in:prospect,client'],
            'filters.property_type_id' => ['nullable', 'exists:property_types,id'],
            'filters.campaign_id' => ['nullable', 'exists:campaigns,id'],
            'filters.source_id' => ['nullable', 'exists:client_sources,id'],
            'filters.budget_min' => ['nullable', 'numeric', 'min:0'],
            'filters.budget_max' => ['nullable', 'numeric', 'gte:filters.budget_min'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la newsletter est obligatoire.',
            'subject.required' => 'L\'objet est obligatoire.',
            'content.required' => 'Le contenu est obligatoire.',
            'filters.budget_max.gte' => 'Le budget maximum doit être supérieur ou égal au budget minimum.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'subject' => 'objet',
            'content' => 'contenu',
            'filters.audience' => 'audience',
        ];
    }
}
