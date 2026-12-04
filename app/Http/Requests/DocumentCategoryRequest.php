<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $categoryId = $this->route('document_category')?->id;

        return [
            'name' => 'required|string|max:100',
            'slug' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('document_categories', 'slug')->ignore($categoryId),
            ],
            'description' => 'nullable|string|max:1000',
            'status' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'slug.unique' => 'Ce slug existe déjà.',
            'sort_order.integer' => 'L\'ordre doit être un nombre entier.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status')) {
            $this->merge([
                'status' => $this->boolean('status'),
            ]);
        } else {
            $this->merge([
                'status' => false,
            ]);
        }
    }
}
