<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientFieldRequest extends FormRequest
{
    /**
     * Déterminer si l'utilisateur est autorisé.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation.
     */
    public function rules(): array
    {
        $clientField = $this->route('client_field');

        return [

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('client_fields', 'slug')
                    ->ignore($clientField),
            ],

            'type' => [
                'required',
                Rule::in([
                    'text',
                    'textarea',
                    'number',
                    'date',
                    'email',
                    'phone',
                    'select',
                    'checkbox',
                ]),
            ],

            'options' => [
                'nullable',
            ],

            'required' => [
                'nullable',
                'boolean',
            ],

            'status' => [
                'nullable',
                'boolean',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],

        ];
    }

    /**
     * Messages personnalisés.
     */
    public function messages(): array
    {
        return [

            'name.required' => 'Le nom est obligatoire.',

            'slug.required' => 'Le slug est obligatoire.',

            'slug.unique' => 'Ce slug existe déjà.',

            'type.required' => 'Le type est obligatoire.',

            'type.in' => 'Le type sélectionné est invalide.',

        ];
    }
}
