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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $appointmentId = $this->input('appointment_id');
            if (! $appointmentId) {
                return;
            }

            $appointment = \App\Models\Appointment::find($appointmentId);
            if (! $appointment) {
                return;
            }

            $user = $this->user();
            $isAdmin = $user && $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

            // 1. Doit appartenir à l'utilisateur (si non-admin)
            if ($user && ! $isAdmin && (int) $appointment->user_id !== (int) $user->id) {
                $validator->errors()->add(
                    'appointment_id',
                    'Vous ne pouvez pas rédiger un compte rendu pour le rendez-vous d’un autre agent.'
                );
            }

            // 2. Le statut doit être Effectué
            if ($appointment->status !== 'Effectué') {
                $validator->errors()->add(
                    'appointment_id',
                    'Le compte rendu ne peut être rédigé que pour un rendez-vous avec le statut « Effectué ».'
                );
            }

            // 3. Un seul compte rendu par rendez-vous
            $existingReportQuery = \App\Models\VisitReport::where('appointment_id', $appointment->id);
            $currentReport = $this->route('visit_report');
            if ($currentReport) {
                $currentReportId = is_object($currentReport) ? $currentReport->id : $currentReport;
                $existingReportQuery->where('id', '!=', $currentReportId);
            }
            if ($existingReportQuery->exists()) {
                $validator->errors()->add(
                    'appointment_id',
                    'Ce rendez-vous possède déjà un compte rendu de visite.'
                );
            }
        });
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
