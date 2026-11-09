<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Détermine si l'utilisateur courant est administrateur.
     */
    public function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Filtre une requête selon le périmètre de l'utilisateur.
     */
    public function scopeByUser(Builder $query, string $column = 'user_id'): Builder
    {
        $user = Auth::user();

        if ($user && ! $this->isAdmin($user)) {
            $query->where($column, $user->id);
        }

        return $query;
    }

    /**
     * KPIs principaux du dashboard avec tendances.
     */
    public function getKpis(): array
    {
        return [
            'users' => $this->getUserKpis(),
            'clients' => $this->getClientKpis(),
            'prospects' => $this->getProspectKpis(),
            'properties' => $this->getPropertyKpis(),
            'available_properties' => $this->getAvailablePropertyKpis(),
            'appointments' => $this->getAppointmentKpis(),
            'transactions' => $this->getTransactionKpis(),
            'sales' => $this->getSalesKpis(),
            'revenue' => $this->getRevenueKpis(),
            'inquiries' => $this->getInquiryKpis(),
        ];
    }

    /**
     * Invalide le cache des KPIs du dashboard.
     */
    public function clearKpiCache(): void
    {
        $user = Auth::user();
        $cacheKey = 'dashboard.kpis.'.($user?->id ?? 'guest');
        Cache::forget($cacheKey);
    }

    /**
     * Retourne l'ID du statut "available", mis en cache.
     */
    public function getAvailableStatusId(): ?int
    {
        return Cache::rememberForever('property_status.available.id', function () {
            return PropertyStatus::where('code', 'available')->value('id');
        });
    }

    /**
     * KPIs utilisateurs.
     */
    private function getUserKpis(): array
    {
        $now = now();

        $result = User::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN '.$this->monthExpression('created_at').' = ? AND '.$this->yearExpression('created_at').' = ? THEN 1 ELSE 0 END) as this_month', [
                str_pad((string) $now->month, 2, '0', STR_PAD_LEFT),
                (string) $now->year,
            ])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_month,
            'trend_label' => 'ce mois',
        ];
    }

    /**
     * KPIs clients.
     */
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

    /**
     * KPIs prospects.
     */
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

    /**
     * KPIs biens.
     */
    private function getPropertyKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $result = Property::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_week', [
                $startOfWeek,
                $endOfWeek,
            ])
            ->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    /**
     * KPIs biens disponibles.
     */
    private function getAvailablePropertyKpis(): array
    {
        $availableStatusId = $this->getAvailableStatusId();

        $value = $availableStatusId
            ? Property::where('property_status_id', $availableStatusId)->count()
            : 0;

        return [
            'value' => $value,
            'trend' => null,
            'trend_label' => '',
        ];
    }

    /**
     * KPIs demandes du portail public.
     */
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

    /**
     * KPIs rendez-vous.
     */
    private function getAppointmentKpis(): array
    {
        $query = Appointment::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(appointment_date) = ? THEN 1 ELSE 0 END) as today', [today()->toDateString()]);

        $result = $this->scopeByUser($query)->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->today,
            'trend_label' => 'aujourd\'hui',
        ];
    }

    /**
     * KPIs transactions.
     */
    private function getTransactionKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $query = Transaction::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_week', [
                $startOfWeek,
                $endOfWeek,
            ]);

        $result = $this->scopeByUser($query)->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    /**
     * KPIs ventes.
     */
    private function getSalesKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $query = Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as this_week', [
                $startOfWeek,
                $endOfWeek,
            ]);

        $result = $this->scopeByUser($query)->first();

        return [
            'value' => (int) $result->total,
            'trend' => (int) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    /**
     * KPIs chiffre d'affaires.
     */
    private function getRevenueKpis(): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $query = Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->selectRaw('COALESCE(SUM(sale_price), 0) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN sale_price ELSE 0 END), 0) as this_week', [
                $startOfWeek,
                $endOfWeek,
            ]);

        $result = $this->scopeByUser($query)->first();

        return [
            'value' => (float) $result->total,
            'trend' => (float) $result->this_week,
            'trend_label' => 'cette semaine',
        ];
    }

    /**
     * Expression SQL pour extraire le mois d'une colonne, compatible MySQL et SQLite.
     */
    private function monthExpression(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%m', {$column})"
            : "MONTH({$column})";
    }

    /**
     * Expression SQL pour extraire l'année d'une colonne, compatible MySQL et SQLite.
     */
    private function yearExpression(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y', {$column})"
            : "YEAR({$column})";
    }

    /**
     * Rendez-vous du jour.
     */
    public function getTodayAppointments(int $limit = 5): Collection
    {
        $query = Appointment::query()
            ->with(['client', 'property', 'user'])
            ->whereDate('appointment_date', today());

        return $this->scopeByUser($query)
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }

    /**
     * Rendez-vous de la semaine.
     */
    public function getWeekAppointments(int $limit = 5): Collection
    {
        $query = Appointment::query()
            ->with(['client', 'property', 'user'])
            ->whereBetween('appointment_date', [now()->startOfWeek(), now()->endOfWeek()]);

        return $this->scopeByUser($query)
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }

    /**
     * Tâches en retard.
     */
    public function getOverdueTasks(int $limit = 5): Collection
    {
        $query = Task::query()
            ->with(['assignedUser', 'taskable'])
            ->whereNull('completed_at')
            ->where('status', '!=', 'annulée')
            ->where('due_date', '<', now());

        return $this->scopeByUser($query, 'assigned_to')
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Tâches à venir.
     */
    public function getUpcomingTasks(int $limit = 5): Collection
    {
        $query = Task::query()
            ->with(['assignedUser', 'taskable'])
            ->whereNull('completed_at')
            ->where('status', '!=', 'annulée')
            ->where('due_date', '>=', now())
            ->where('due_date', '<=', now()->addDays(7));

        return $this->scopeByUser($query, 'assigned_to')
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Dernières transactions.
     */
    public function getRecentTransactions(int $limit = 5): Collection
    {
        $query = Transaction::query()
            ->with(['client', 'property', 'user'])
            ->latest();

        return $this->scopeByUser($query)
            ->limit($limit)
            ->get();
    }

    /**
     * Derniers clients.
     */
    public function getRecentClients(int $limit = 5): Collection
    {
        return Client::query()
            ->with(['propertyType', 'assignedTo'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Statistiques des demandes du portail public.
     */
    public function getInquiryStats(): array
    {
        $query = Inquiry::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as new_count', ['new'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress_count', ['in_progress'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as contacted_count', ['contacted'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as processed_count', ['processed'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled_count', ['cancelled'])
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today_count', [today()->toDateString()]);

        $result = $this->scopeByUser($query, 'assigned_to')->first();

        return [
            'total' => (int) $result->total,
            'new' => (int) $result->new_count,
            'in_progress' => (int) $result->in_progress_count,
            'contacted' => (int) $result->contacted_count,
            'processed' => (int) $result->processed_count,
            'cancelled' => (int) $result->cancelled_count,
            'today' => (int) $result->today_count,
        ];
    }

    /**
     * Dernières demandes du portail public.
     */
    public function getRecentInquiries(int $limit = 5): Collection
    {
        $query = Inquiry::query()
            ->with(['client', 'project', 'property', 'assignedTo'])
            ->latest();

        return $this->scopeByUser($query, 'assigned_to')
            ->limit($limit)
            ->get();
    }

    /**
     * Derniers biens disponibles (status = available).
     */
    public function getRecentAvailableProperties(int $limit = 5): Collection
    {
        return Property::query()
            ->with(['phase.project', 'propertyType', 'propertyStatus', 'coverImage'])
            ->available()
            ->latest()
            ->limit($limit)
            ->get();
    }
}
