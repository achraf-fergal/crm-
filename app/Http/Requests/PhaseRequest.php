<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PhaseRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé.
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
        $phase = $this->route('phase');

        return [

            'project_id' => [
                'required',
                'exists:projects,id',
            ],

            'reference' => [
                'required',
                'string',
                'max:50',
                Rule::unique('phases', 'reference')->ignore($phase),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'status' => [
                'required',
                'boolean',
            ],

            'is_published' => [
                'nullable',
                'boolean',
            ],

            'published_at' => [
                'nullable',
                'date',
            ],

        ];
    }

    /**
     * Messages personnalisés.
     */
    public function messages(): array
    {
        return [

            'project_id.required' => 'Veuillez sélectionner un projet.',

            'project_id.exists' => 'Le projet sélectionné est invalide.',

            'reference.required' => 'La référence est obligatoire.',

            'reference.unique' => 'Cette référence existe déjà.',

            'name.required' => 'Le nom de la tranche est obligatoire.',

            'status.required' => 'Veuillez sélectionner un statut.',

        ];
    }
}
