<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class InquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'inquiry_type' => ['required', 'in:contact,visit,info_project,info_property'],
            'property_reference' => ['nullable', 'string', 'max:50'],
            'project_reference' => ['nullable', 'string', 'max:50'],
            'preferred_date' => ['nullable', 'date'],
            'preferred_time' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'phone' => 'téléphone',
            'email' => 'email',
            'message' => 'message',
            'inquiry_type' => 'type de demande',
            'preferred_date' => 'date souhaitée',
            'preferred_time' => 'heure souhaitée',
        ];
    }
}
