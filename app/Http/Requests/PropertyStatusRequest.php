<?php

namespace App\Http\Requests;

use App\Models\PropertyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $propertyStatus = $this->route('property_status');
        $id = $propertyStatus instanceof PropertyStatus ? $propertyStatus->id : $propertyStatus;

        return [
            'code' => $id
                ? ['nullable', 'string', 'max:50', Rule::unique('property_statuses')->ignore($id)]
                : ['required', 'string', 'max:50', Rule::unique('property_statuses')],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['boolean'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Le code est obligatoire.',
            'code.unique' => 'Ce code existe déjà.',
            'name.required' => 'Le nom est obligatoire.',
            'color.regex' => 'La couleur doit être au format hexadécimal (#RRGGBB).',
        ];
    }
}
