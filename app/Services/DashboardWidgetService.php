<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\DashboardWidget;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardWidgetService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    /**
     * Prépare les données d'affichage d'un widget.
     */
    public function render(DashboardWidget $widget): array
    {
        $config = $widget->config ?? [];

        return [
            'id' => $widget->id,
            'type' => $widget->type,
            'metric' => $widget->metric,
            'name' => $widget->name,
            'title' => $config['title'] ?? $widget->name,
            'icon' => $config['icon'] ?? $this->defaultIcon($widget->type, $widget->metric),
            'color' => $config['color'] ?? $this->defaultColor($widget->metric),
            'data' => $this->resolveData($widget),
        ];
    }

    /**
     * Retourne les widgets actifs visibles par l'utilisateur courant.
     */
    public function getVisibleWidgets(): array
    {
        $user = Auth::user();

        $query = DashboardWidget::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($user && ! $this->dashboardService->isAdmin($user)) {
            $query->where(function (Builder $q) use ($user) {
                $q->whereDoesntHave('roles')
                    ->orWhereHas('roles', function ($roleQuery) use ($user) {
                        $roleQuery->whereIn('id', $user->roles->pluck('id'));
                    });
            });
        }

        return $query->get()
            ->map(fn (DashboardWidget $widget) => $this->render($widget))
            ->toArray();
    }

    /**
     * Résout les données brutes selon la métrique et le type de widget.
     */
    private function resolveData(DashboardWidget $widget): array
    {
        $metric = $widget->metric;
        $type = $widget->type;

        $raw = match ($metric) {
            'clients_total' => $this->getClientKpis(),
            'clients_activity' => $this->getClientActivityKpis(),
            'clients_active_this_month' => $this->getClientsActiveThisMonthKpis(),
            'prospects_total' => $this->getProspectKpis(),
            'properties_total' => $this->getPropertyKpis(),
            'available_properties_total' => $this->getAvailablePropertyKpis(),
            'properties_by_type' => $this->getPropertiesByType(),
            'properties_available_vs_sold' => $this->getPropertiesAvailableVsSold(),
            'transactions_total' => $this->getTransactionKpis(),
            'sales_total' => $this->getSalesKpis(),
            'revenue_total' => $this->getRevenueKpis(),
            'appointments_total' => $this->getAppointmentKpis(),
            'inquiries_total' => $this->getInquiryKpis(),
            'sales_by_month' => $this->getSalesByMonth(),
            'properties_by_status' => $this->getPropertiesByStatus(),
            'inquiries_by_status' => $this->getInquiriesByStatus(),
            'appointments_by_month' => $this->getAppointmentsByMonth(),
            default => ['value' => 0, 'trend' => null, 'trend_label' => ''],
        };

        return match ($type) {
            'kpi' => $this->formatKpi($raw),
            'bar_chart', 'line_chart', 'doughnut_chart' => $this->formatChart($raw),
            'table' => $this->formatTable($widget, $raw),
            'list' => $this->formatList($widget, $raw),
            default => $raw,
        };
    }

    private function formatKpi(array $raw): array
    {
        return [
            'value' => $raw['value'] ?? 0,
            'trend' => $raw['trend'] ?? null,
            'trend_label' => $raw['trend_label'] ?? '',
            'total' => $raw['total'] ?? null,
            'active' => $raw['active'] ?? null,
            'inactive' => $raw['inactive'] ?? null,
        ];
    }

    private function formatChart(array $raw): array
    {
        if (isset($raw['labels'])) {
            return $raw;
        }

        return [
            'labels' => [$raw['label'] ?? 'Total'],
            'data' => [$raw['value'] ?? 0],
        ];
    }

    private function formatTable(DashboardWidget $widget, array $raw): array
    {
        $limit = $widget->config['limit'] ?? 5;

        return [
            'headers' => $raw['headers'] ?? ['Libellé', 'Valeur'],
            'rows' => array_slice($raw['rows'] ?? [], 0, $limit),
        ];
    }

    private function formatList(DashboardWidget $widget, array $raw): array
    {
        $limit = $widget->config['limit'] ?? 5;

        return [
            'items' => array_slice($raw['items'] ?? [], 0, $limit),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Métriques simples */
    /* ------------------------------------------------------------------ */

    private function getClientKpis(): array
    {
        $result = Client::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today', [today()->toDateString()])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->today,
            'trend_label' => 'aujourd\'hui',
        ];
    }

    private function getClientActivityKpis(): array
    {
        $result = Client::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
            ->first();

        return [
            'total' => (int) $result->total,
            'active' => (int) $result->active,
            'inactive' => (int) $result->inactive,
            'labels' => ['Actifs', 'Inactifs'],
            'data' => [(int) $result->active, (int) $result->inactive],
            'headers' => ['Activité', 'Nombre'],
            'rows' => [
                ['Actifs', (int) $result->active],
                ['Inactifs', (int) $result->inactive],
                ['Total', (int) $result->total],
            ],
            'items' => [
                ['label' => 'Actifs', 'value' => (int) $result->active],
                ['label' => 'Inactifs', 'value' => (int) $result->inactive],
            ],
        ];
    }

    private function getProspectKpis(): array
    {
        $result = Client::query()
            ->where('status', 'prospect')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today', [today()->toDateString()])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->today,
            'trend_label' => 'aujourd\'hui',
        ];
    }

    private function getPropertyKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $result = Property::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_week', [$startOfWeek, $endOfWeek])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    private function getAvailablePropertyKpis(): array
    {
        $availableStatusId = $this->dashboardService->getAvailableStatusId();

        $value = $availableStatusId
            ? Property::where('property_status_id', $availableStatusId)->count()
            : 0;

        return [
            'value' => $value,
            'trend' => null,
            'trend_label' => '',
        ];
    }

    private function getClientsActiveThisMonthKpis(): array
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $result = Client::query()
            ->where('is_active', true)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_month', [$startOfMonth, $endOfMonth])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_month,
            'trend_label' => 'ce mois',
        ];
    }

    private function getPropertiesByType(): array
    {
        $rows = PropertyType::query()
            ->leftJoin('properties', 'properties.property_type_id', '=', 'property_types.id')
            ->selectRaw('property_types.name as label')
            ->selectRaw('COUNT(properties.id) as value')
            ->groupBy('property_types.id', 'property_types.name')
            ->orderByDesc('value')
            ->get();

        return [
            'labels' => $rows->pluck('label')->toArray(),
            'data' => $rows->pluck('value')->toArray(),
        ];
    }

    private function getPropertiesAvailableVsSold(): array
    {
        $availableStatusId = $this->dashboardService->getAvailableStatusId();
        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        $available = $availableStatusId ? Property::where('property_status_id', $availableStatusId)->count() : 0;
        $sold = $soldStatusId ? Property::where('property_status_id', $soldStatusId)->count() : 0;

        return [
            'labels' => ['Disponibles', 'Vendus'],
            'data' => [$available, $sold],
        ];
    }

    private function getTransactionKpis(): array
    {
        $result = $this->transactionKpisQuery()->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    private function getSalesKpis(): array
    {
        $result = $this->transactionKpisQuery()
            ->where('status', Transaction::STATUS_VENDU)
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    private function getRevenueKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $query = Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->selectRaw('COALESCE(SUM(sale_price), 0) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN sale_price ELSE 0 END), 0) as this_week', [$startOfWeek, $endOfWeek]);

        $result = $this->dashboardService->scopeByUser($query)->first();

        return [
            'value' => (float) $result->total,
            'trend' => (float) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    private function getAppointmentKpis(): array
    {
        $query = Appointment::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(appointment_date) = ? THEN 1 ELSE 0 END) as today', [today()->toDateString()]);

        $result = $this->dashboardService->scopeByUser($query)->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->today,
            'trend_label' => 'aujourd\'hui',
        ];
    }

    private function getInquiryKpis(): array
    {
        $result = Inquiry::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today', [today()->toDateString()])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->today,
            'trend_label' => 'aujourd\'hui',
        ];
    }

    private function transactionKpisQuery(): Builder
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $query = Transaction::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_week', [$startOfWeek, $endOfWeek]);

        return $this->dashboardService->scopeByUser($query);
    }

    /* ------------------------------------------------------------------ */
    /* Métriques graphiques */
    /* ------------------------------------------------------------------ */

    private function getSalesByMonth(): array
    {
        $rows = Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw($this->monthColumn('created_at').' as month')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $this->fillMonthlySeries($rows, 'month', 'count');
    }

    private function getAppointmentsByMonth(): array
    {
        $rows = Appointment::query()
            ->where('appointment_date', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw($this->monthColumn('appointment_date').' as month')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $this->fillMonthlySeries($rows, 'month', 'count');
    }

    /**
     * Retourne l'expression SQL pour formater une colonne date en "YYYY-MM",
     * compatible MySQL et SQLite.
     */
    private function monthColumn(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    private function getPropertiesByStatus(): array
    {
        $rows = PropertyStatus::query()
            ->leftJoin('properties', 'properties.property_status_id', '=', 'property_statuses.id')
            ->selectRaw('property_statuses.name as label')
            ->selectRaw('COUNT(properties.id) as value')
            ->groupBy('property_statuses.id', 'property_statuses.name')
            ->orderByDesc('value')
            ->get();

        return [
            'labels' => $rows->pluck('label')->toArray(),
            'data' => $rows->pluck('value')->toArray(),
        ];
    }

    private function getInquiriesByStatus(): array
    {
        $rows = Inquiry::query()
            ->selectRaw('status as label')
            ->selectRaw('COUNT(*) as value')
            ->groupBy('status')
            ->get();

        $labels = $rows->pluck('label')->map(fn ($status) => __("inquiry.status.$status"))->toArray();

        return [
            'labels' => $labels,
            'data' => $rows->pluck('value')->toArray(),
        ];
    }

    private function fillMonthlySeries($rows, string $keyColumn, string $valueColumn): array
    {
        $months = collect();
        for ($i = 11; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }

        $mapped = $rows->keyBy($keyColumn);

        return [
            'labels' => $months->map(fn ($m) => Carbon::createFromFormat('Y-m', $m)->translatedFormat('M Y'))->toArray(),
            'data' => $months->map(fn ($m) => (int) ($mapped[$m]->{$valueColumn} ?? 0))->toArray(),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Helpers visuels */
    /* ------------------------------------------------------------------ */

    private function defaultIcon(string $type, string $metric): string
    {
        return match ($metric) {
            'clients_total' => 'ri-user-line',
            'clients_activity' => 'ri-user-follow-line',
            'clients_active_this_month' => 'ri-user-star-line',
            'prospects_total' => 'ri-user-search-line',
            'properties_total', 'available_properties_total' => 'ri-home-line',
            'properties_by_type' => 'ri-home-gear-line',
            'properties_available_vs_sold' => 'ri-home-smile-line',
            'transactions_total' => 'ri-exchange-line',
            'sales_total' => 'ri-checkbox-circle-line',
            'revenue_total' => 'ri-money-dirham-circle-line',
            'appointments_total' => 'ri-calendar-event-line',
            'inquiries_total' => 'ri-mail-send-line',
            default => 'ri-bar-chart-box-line',
        };
    }

    private function defaultColor(string $metric): string
    {
        return match ($metric) {
            'clients_total' => '#2563EB',
            'clients_activity' => '#10B981',
            'clients_active_this_month' => '#0891B2',
            'prospects_total' => '#D97706',
            'properties_total' => '#059669',
            'available_properties_total' => '#10B981',
            'properties_by_type' => '#7E22CE',
            'properties_available_vs_sold' => '#B45309',
            'transactions_total' => '#7E22CE',
            'sales_total' => '#0891B2',
            'revenue_total' => '#B45309',
            'appointments_total' => '#4338CA',
            'inquiries_total' => '#2563EB',
            default => '#64748B',
        };
    }
}
