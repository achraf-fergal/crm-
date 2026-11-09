<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['required', 'exists:users,id'],
            'due_date' => ['required', 'date'],
            'status' => ['required', 'in:à faire,en cours,terminée,annulée'],
            'priority' => ['required', 'in:faible,normale,haute,urgente'],
            'taskable_type' => ['nullable', 'string'],
            'taskable_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre',
            'description' => 'description',
            'assigned_to' => 'responsable',
            'due_date' => 'date limite',
            'status' => 'statut',
            'priority' => 'priorité',
        ];
    }
}
