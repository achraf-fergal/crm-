<?php

namespace App\Http\Requests;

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
            'assigned_to' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:new,contacted,in_progress,processed,cancelled'],
            'notes' => ['nullable', 'string'],
            'preferred_date' => ['nullable', 'date'],
            'preferred_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return [
            'assigned_to' => 'commercial affecté',
            'status' => 'statut',
            'notes' => 'notes internes',
            'preferred_date' => 'date préférée',
            'preferred_time' => 'heure préférée',
        ];
    }
}
