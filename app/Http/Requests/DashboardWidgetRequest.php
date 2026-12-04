<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $widget = $this->route('dashboard_widget');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dashboard_widgets', 'name')->ignore($widget),
            ],
            'type' => [
                'required',
                Rule::in(['kpi', 'bar_chart', 'line_chart', 'doughnut_chart', 'table', 'list']),
            ],
            'metric' => [
                'required',
                Rule::in($this->allowedMetrics()),
            ],
            'config' => [
                'nullable',
                'array',
            ],
            'config.title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'config.icon' => [
                'nullable',
                'string',
                'max:100',
            ],
            'config.color' => [
                'nullable',
                'string',
                'max:50',
            ],
            'config.limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],
            'roles' => [
                'nullable',
                'array',
            ],
            'roles.*' => [
                'integer',
                'exists:roles,id',
            ],
            'sort_order' => [
                'nullable',
                'integer',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du widget est obligatoire.',
            'type.required' => 'Le type de widget est obligatoire.',
            'type.in' => 'Le type de widget sélectionné est invalide.',
            'metric.required' => 'La métrique est obligatoire.',
            'metric.in' => 'La métrique sélectionnée est invalide.',
        ];
    }

    /**
     * Liste des métriques autorisées.
     */
    private function allowedMetrics(): array
    {
        return [
            'clients_total',
            'prospects_total',
            'properties_total',
            'available_properties_total',
            'transactions_total',
            'sales_total',
            'revenue_total',
            'appointments_total',
            'inquiries_total',
            'sales_by_month',
            'properties_by_status',
            'inquiries_by_status',
            'appointments_by_month',
        ];
    }
}
