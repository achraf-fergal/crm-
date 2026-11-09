<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardWidgetRequest;
use App\Models\AuditLog;
use App\Models\DashboardWidget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardWidgetController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:dashboard-widgets.view', only: ['index']),
            new Middleware('permission:dashboard-widgets.create', only: ['create', 'store']),
            new Middleware('permission:dashboard-widgets.edit', only: ['edit', 'update', 'toggle']),
            new Middleware('permission:dashboard-widgets.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $widgets = DashboardWidget::query()
            ->with('roles')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard-widgets.index', compact('widgets'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();
        $types = $this->widgetTypes();
        $metrics = $this->widgetMetrics();
        $metricTypes = $this->metricCompatibleTypes();

        return view('dashboard-widgets.create', compact('roles', 'types', 'metrics', 'metricTypes'));
    }

    public function store(DashboardWidgetRequest $request): RedirectResponse
    {
        $widget = DashboardWidget::create([
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'metric' => $request->input('metric'),
            'config' => $this->cleanConfig($request->input('config')),
            'sort_order' => $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]);

        $widget->roles()->sync($request->input('roles', []));

        $this->logAudit('dashboard_widget_created', "Création du widget : {$widget->name}", $widget);

        return redirect()
            ->route('dashboard-widgets.index')
            ->with('success', 'Widget créé avec succès.');
    }

    public function edit(DashboardWidget $dashboardWidget): View
    {
        $roles = Role::orderBy('name')->get();
        $types = $this->widgetTypes();
        $metrics = $this->widgetMetrics();
        $metricTypes = $this->metricCompatibleTypes();

        return view('dashboard-widgets.edit', compact('dashboardWidget', 'roles', 'types', 'metrics', 'metricTypes'));
    }

    public function update(DashboardWidgetRequest $request, DashboardWidget $dashboardWidget): RedirectResponse
    {
        $dashboardWidget->update([
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'metric' => $request->input('metric'),
            'config' => $this->cleanConfig($request->input('config')),
            'sort_order' => $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $dashboardWidget->roles()->sync($request->input('roles', []));

        $this->logAudit('dashboard_widget_updated', "Modification du widget : {$dashboardWidget->name}", $dashboardWidget);

        return redirect()
            ->route('dashboard-widgets.index')
            ->with('success', 'Widget modifié avec succès.');
    }

    public function destroy(DashboardWidget $dashboardWidget): RedirectResponse
    {
        $name = $dashboardWidget->name;

        $dashboardWidget->delete();

        $this->logAudit('dashboard_widget_deleted', "Suppression du widget : {$name}");

        return redirect()
            ->route('dashboard-widgets.index')
            ->with('success', 'Widget supprimé avec succès.');
    }

    public function toggle(DashboardWidget $dashboardWidget): RedirectResponse
    {
        $dashboardWidget->update(['is_active' => ! $dashboardWidget->is_active]);

        $status = $dashboardWidget->is_active ? 'activé' : 'désactivé';

        $this->logAudit(
            'dashboard_widget_toggled',
            "Widget {$status} : {$dashboardWidget->name}",
            $dashboardWidget,
            ['is_active' => $dashboardWidget->is_active]
        );

        return redirect()
            ->route('dashboard-widgets.index')
            ->with('success', "Widget {$status} avec succès.");
    }

    /**
     * Types de widgets disponibles.
     */
    private function widgetTypes(): array
    {
        return [
            'kpi' => 'KPI (indicateur)',
            'bar_chart' => 'Graphique en barres',
            'line_chart' => 'Graphique en lignes',
            'doughnut_chart' => 'Graphique en anneau',
            'table' => 'Tableau',
            'list' => 'Liste',
        ];
    }

    /**
     * Métriques disponibles.
     */
    private function widgetMetrics(): array
    {
        return [
            'clients_total' => 'Total clients',
            'clients_activity' => 'Clients actifs / inactifs',
            'prospects_total' => 'Total prospects',
            'properties_total' => 'Total biens',
            'available_properties_total' => 'Biens disponibles',
            'transactions_total' => 'Total transactions',
            'sales_total' => 'Total ventes',
            'revenue_total' => 'Chiffre d\'affaires',
            'appointments_total' => 'Total rendez-vous',
            'inquiries_total' => 'Total demandes portail',
            'sales_by_month' => 'Ventes par mois',
            'properties_by_status' => 'Biens par statut',
            'inquiries_by_status' => 'Demandes par statut',
            'appointments_by_month' => 'Rendez-vous par mois',
        ];
    }

    /**
     * Types de widgets compatibles avec chaque métrique.
     */
    private function metricCompatibleTypes(): array
    {
        return [
            'clients_total' => 'kpi',
            'clients_activity' => 'kpi,doughnut_chart,table,list',
            'prospects_total' => 'kpi',
            'properties_total' => 'kpi',
            'available_properties_total' => 'kpi',
            'transactions_total' => 'kpi',
            'sales_total' => 'kpi',
            'revenue_total' => 'kpi',
            'appointments_total' => 'kpi',
            'inquiries_total' => 'kpi',
            'sales_by_month' => 'bar_chart,line_chart',
            'appointments_by_month' => 'bar_chart,line_chart',
            'properties_by_status' => 'bar_chart,doughnut_chart',
            'inquiries_by_status' => 'bar_chart,doughnut_chart',
        ];
    }

    /**
     * Nettoie la configuration en supprimant les clés vides.
     */
    private function cleanConfig(?array $config): array
    {
        if (! is_array($config)) {
            return [];
        }

        return array_filter($config, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Enregistre une entrée d\'audit.
     */
    private function logAudit(string $action, string $description, ?DashboardWidget $widget = null, array $extra = []): void
    {
        $risk = AuditLog::riskLevel($action);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => array_merge([
                'user_name' => auth()->user()?->name,
                'widget_id' => $widget?->id,
                'widget_name' => $widget?->name,
                'risk_label' => $risk['label'],
            ], $extra),
        ]);
    }
}
