<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VisitReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'appointment_id' => 'required|exists:appointments,id',

            'client_present' => 'required|boolean',

            'interest_level' => 'required|in:Très intéressé,Intéressé,À réfléchir,Pas intéressé',

            'comments' => 'nullable|string|max:2000',

            'next_action' => 'nullable|string|max:1000',

            'follow_up_date' => 'nullable|date|after_or_equal:today',
        ];
    }

    /**
     * Messages personnalisés.
     */
    public function messages(): array
    {
        return [
            'appointment_id.required' => 'Le rendez-vous est obligatoire.',
            'appointment_id.exists' => 'Le rendez-vous sélectionné est invalide.',

            'client_present.required' => 'Veuillez indiquer si le client était présent.',

            'interest_level.required' => 'Veuillez sélectionner le niveau d\'intérêt.',

            'follow_up_date.after_or_equal' => 'La date de relance doit être aujourd\'hui ou une date future.',
        ];
    }
}
