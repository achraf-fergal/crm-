<?php

namespace App\Http\Requests;

use App\Models\ClientSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clientSource = $this->route('client_source');
        $id = $clientSource instanceof ClientSource ? $clientSource->id : $clientSource;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('client_sources')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.unique' => 'Ce nom existe déjà.',
            'color.regex' => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
