<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('property_type');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('property_types', 'name')->ignore($id),
            ],

            'description' => 'nullable|string|max:1000',

            'status' => 'required|boolean',
            'fields.name.*' => [
                'nullable',
                'string',
            ],

            'fields.type.*' => [
                'nullable',
                'string',
            ],
        ];
    }
}
