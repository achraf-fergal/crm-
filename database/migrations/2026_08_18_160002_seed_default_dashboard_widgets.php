<?php

use App\Models\DashboardWidget;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('dashboard_widgets')) {
            return;
        }

        $super = Role::firstOrCreate(['name' => 'Super Administrateur', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $commercial = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);

        $firstUser = User::first();

        $widgets = [
            [
                'name' => 'KPI Clients',
                'type' => 'kpi',
                'metric' => 'clients_total',
                'config' => ['title' => 'Clients', 'icon' => 'ri-user-line', 'color' => '#2563EB'],
                'sort_order' => 10,
            ],
            [
                'name' => 'KPI Prospects',
                'type' => 'kpi',
                'metric' => 'prospects_total',
                'config' => ['title' => 'Prospects', 'icon' => 'ri-user-search-line', 'color' => '#D97706'],
                'sort_order' => 20,
            ],
            [
                'name' => 'KPI Biens',
                'type' => 'kpi',
                'metric' => 'properties_total',
                'config' => ['title' => 'Biens', 'icon' => 'ri-home-line', 'color' => '#059669'],
                'sort_order' => 30,
            ],
            [
                'name' => 'KPI Transactions',
                'type' => 'kpi',
                'metric' => 'transactions_total',
                'config' => ['title' => 'Transactions', 'icon' => 'ri-exchange-line', 'color' => '#7E22CE'],
                'sort_order' => 40,
            ],
            [
                'name' => 'KPI Chiffre d\'affaires',
                'type' => 'kpi',
                'metric' => 'revenue_total',
                'config' => ['title' => 'Chiffre d\'affaires', 'icon' => 'ri-money-dirham-circle-line', 'color' => '#B45309'],
                'sort_order' => 50,
            ],
            [
                'name' => 'KPI Ventes',
                'type' => 'kpi',
                'metric' => 'sales_total',
                'config' => ['title' => 'Ventes', 'icon' => 'ri-checkbox-circle-line', 'color' => '#0891B2'],
                'sort_order' => 60,
            ],
            [
                'name' => 'KPI Rendez-vous',
                'type' => 'kpi',
                'metric' => 'appointments_total',
                'config' => ['title' => 'Rendez-vous', 'icon' => 'ri-calendar-event-line', 'color' => '#4338CA'],
                'sort_order' => 70,
            ],
            [
                'name' => 'KPI Biens disponibles',
                'type' => 'kpi',
                'metric' => 'available_properties_total',
                'config' => ['title' => 'Biens disponibles', 'icon' => 'ri-home-smile-line', 'color' => '#10B981'],
                'sort_order' => 80,
            ],
            [
                'name' => 'KPI Demandes portail',
                'type' => 'kpi',
                'metric' => 'inquiries_total',
                'config' => ['title' => 'Demandes portail', 'icon' => 'ri-mail-send-line', 'color' => '#2563EB'],
                'sort_order' => 90,
            ],
            [
                'name' => 'Graphique ventes par mois',
                'type' => 'line_chart',
                'metric' => 'sales_by_month',
                'config' => ['title' => 'Ventes par mois', 'color' => '#0891B2'],
                'sort_order' => 100,
            ],
            [
                'name' => 'Graphique biens par statut',
                'type' => 'doughnut_chart',
                'metric' => 'properties_by_status',
                'config' => ['title' => 'Biens par statut'],
                'sort_order' => 110,
            ],
            [
                'name' => 'KPI Clients actifs',
                'type' => 'kpi',
                'metric' => 'clients_active_this_month',
                'config' => ['title' => 'Clients actifs', 'icon' => 'ri-user-star-line', 'color' => '#0891B2'],
                'sort_order' => 120,
            ],
            [
                'name' => 'Graphique biens par type',
                'type' => 'doughnut_chart',
                'metric' => 'properties_by_type',
                'config' => ['title' => 'Biens par type'],
                'sort_order' => 130,
            ],
            [
                'name' => 'Graphique disponibles vs vendus',
                'type' => 'doughnut_chart',
                'metric' => 'properties_available_vs_sold',
                'config' => ['title' => 'Disponibles vs vendus'],
                'sort_order' => 140,
            ],
        ];

        foreach ($widgets as $data) {
            $widget = DashboardWidget::firstOrCreate(
                ['name' => $data['name']],
                array_merge($data, [
                    'is_active' => true,
                    'created_by' => $firstUser?->id,
                ])
            );

            $widget->roles()->syncWithoutDetaching([
                $super->id,
                $admin->id,
                $commercial->id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('dashboard_widgets')) {
            return;
        }

        DashboardWidget::whereIn('name', [
            'KPI Clients',
            'KPI Prospects',
            'KPI Biens',
            'KPI Transactions',
            'KPI Chiffre d\'affaires',
            'KPI Ventes',
            'KPI Rendez-vous',
            'KPI Biens disponibles',
            'KPI Demandes portail',
            'Graphique ventes par mois',
            'Graphique biens par statut',
            'KPI Clients actifs',
            'Graphique biens par type',
            'Graphique disponibles vs vendus',
        ])->delete();
    }
};
