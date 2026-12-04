<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'document_category_id' => 'required|exists:document_categories,id',
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:5000',
        ];

        if ($this->isMethod('POST')) {
            $rules['documentable_type'] = 'required|string|in:App\\Models\\Client,App\\Models\\Property,App\\Models\\Transaction,App\\Models\\Appointment,App\\Models\\Project';
            $rules['documentable_id'] = 'required|integer';
            $rules['file'] = [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt',
                'max:10240',
            ];
        } else {
            $rules['documentable_type'] = 'nullable|string|in:App\\Models\\Client,App\\Models\\Property,App\\Models\\Transaction,App\\Models\\Appointment,App\\Models\\Project';
            $rules['documentable_id'] = 'nullable|integer';
            $rules['file'] = [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt',
                'max:10240',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'document_category_id.required' => 'La catégorie est obligatoire.',
            'document_category_id.exists' => 'La catégorie sélectionnée est invalide.',
            'documentable_type.required' => 'Le type de parent est obligatoire.',
            'documentable_type.in' => 'Le type de parent sélectionné est invalide.',
            'documentable_id.required' => 'L\'élément parent est obligatoire.',
            'title.required' => 'Le titre est obligatoire.',
            'file.required' => 'Le fichier est obligatoire.',
            'file.mimes' => 'Le fichier doit être au format PDF, JPG, PNG, DOC, DOCX, XLS, XLSX ou TXT.',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ];
    }
}
