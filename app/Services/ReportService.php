<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Détermine si l'utilisateur courant est administrateur (voir tout).
     */
    public function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Filtre une requête Client selon l'utilisateur et les dates.
     * Pour un commercial : assigned_to OU created_by = user_id.
     * Pour un admin : filtre commercial_id optionnel.
     */
    public function filterClients(Builder $query, array $filters, User $user): Builder
    {
        $this->applyUserScope($query, $filters, $user, 'assigned_to', 'created_by');
        $this->applyDateRange($query, $filters, 'created_at');

        return $query;
    }

    /**
     * Filtre une requête Transaction selon l'utilisateur et les dates.
     * La colonne de date par défaut est created_at ; peut être surchargée via $dateColumn.
     */
    public function filterTransactions(Builder $query, array $filters, User $user, string $dateColumn = 'created_at'): Builder
    {
        $this->applyUserScope($query, $filters, $user, 'user_id');
        $this->applyDateRange($query, $filters, $dateColumn);

        return $query;
    }

    /**
     * Filtre une requête Appointment selon l'utilisateur et les dates.
     */
    public function filterAppointments(Builder $query, array $filters, User $user, string $dateColumn = 'appointment_date'): Builder
    {
        $this->applyUserScope($query, $filters, $user, 'user_id');
        $this->applyDateRange($query, $filters, $dateColumn);

        return $query;
    }

    /**
     * Filtre une requête Property sur les dates uniquement (pas d'attribution utilisateur).
     */
    public function filterProperties(Builder $query, array $filters): Builder
    {
        $this->applyDateRange($query, $filters, 'created_at');

        return $query;
    }

    /**
     * Applique le périmètre utilisateur à une requête.
     */
    protected function applyUserScope(Builder $query, array $filters, User $user, string $primaryColumn, ?string $secondaryColumn = null): void
    {
        if ($this->isAdmin($user)) {
            if (! empty($filters['commercial_id'])) {
                $commercialId = (int) $filters['commercial_id'];

                if ($secondaryColumn) {
                    $query->where(function (Builder $q) use ($commercialId, $primaryColumn, $secondaryColumn) {
                        $q->where($primaryColumn, $commercialId)
                            ->orWhere($secondaryColumn, $commercialId);
                    });
                } else {
                    $query->where($primaryColumn, $commercialId);
                }
            }
        } else {
            if ($secondaryColumn) {
                $query->where(function (Builder $q) use ($user, $primaryColumn, $secondaryColumn) {
                    $q->where($primaryColumn, $user->id)
                        ->orWhere($secondaryColumn, $user->id);
                });
            } else {
                $query->where($primaryColumn, $user->id);
            }
        }
    }

    /**
     * Applique une plage de dates sur une colonne donnée.
     */
    protected function applyDateRange(Builder $query, array $filters, string $column): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }
    }

    /**
     * Retourne les dates de début/fin normalisées.
     * Retourne null pour les bornes non renseignées (période "Tout").
     */
    public function getPeriodBounds(array $filters): array
    {
        $dateFrom = ! empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : null;

        $dateTo = ! empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : null;

        return [$dateFrom, $dateTo];
    }

    /**
     * KPIs principaux.
     */
    public function getKpis(array $filters, User $user): array
    {
        $totalClients = (clone Client::query())->tap(fn (Builder $q) => $this->filterClients($q, $filters, $user))->count();

        $totalProspects = (clone Client::query())
            ->where('status', 'prospect')
            ->tap(fn (Builder $q) => $this->filterClients($q, $filters, $user))
            ->count();

        $propertiesQuery = $this->filterProperties(Property::query(), $filters);
        $availableStatusId = PropertyStatus::where('code', 'available')->value('id');
        $reservedStatusId = PropertyStatus::where('code', 'reserved')->value('id');
        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        $availableProperties = $availableStatusId
            ? (clone $propertiesQuery)->where('property_status_id', $availableStatusId)->count()
            : 0;
        $reservedProperties = $reservedStatusId
            ? (clone $propertiesQuery)->where('property_status_id', $reservedStatusId)->count()
            : 0;
        $soldProperties = $soldStatusId
            ? (clone $propertiesQuery)->where('property_status_id', $soldStatusId)->count()
            : 0;

        $totalTransactions = (clone Transaction::query())
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user))
            ->count();

        $salesQuery = (clone Transaction::query())
            ->where('status', Transaction::STATUS_VENDU)
            ->whereNotNull('sold_at')
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user, 'sold_at'));

        $totalSales = $salesQuery->count();
        $revenue = (float) $salesQuery->sum('sale_price');

        $totalAppointments = (clone Appointment::query())
            ->tap(fn (Builder $q) => $this->filterAppointments($q, $filters, $user))
            ->count();

        $conversionRate = $totalTransactions > 0
            ? round(($totalSales / $totalTransactions) * 100, 2)
            : 0;

        return [
            'total_clients' => $totalClients,
            'total_prospects' => $totalProspects,
            'available_properties' => $availableProperties,
            'reserved_properties' => $reservedProperties,
            'sold_properties' => $soldProperties,
            'total_transactions' => $totalTransactions,
            'total_sales' => $totalSales,
            'revenue' => $revenue,
            'total_appointments' => $totalAppointments,
            'conversion_rate' => $conversionRate,
        ];
    }

    /**
     * Tendances mensuelles (mois en cours vs mois précédent).
     */
    public function getTrends(User $user): array
    {
        $currentMonth = [now()->startOfMonth(), now()->endOfMonth()];
        $previousMonth = [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $currentClients = $this->countClientsInPeriod($currentMonth, $user);
        $previousClients = $this->countClientsInPeriod($previousMonth, $user);

        $currentProspects = $this->countClientsInPeriod($currentMonth, $user, 'prospect');
        $previousProspects = $this->countClientsInPeriod($previousMonth, $user, 'prospect');

        $currentTransactions = $this->countTransactionsInPeriod($currentMonth, $user);
        $previousTransactions = $this->countTransactionsInPeriod($previousMonth, $user);

        $currentSales = $this->countSalesInPeriod($currentMonth, $user);
        $previousSales = $this->countSalesInPeriod($previousMonth, $user);

        $currentRevenue = $this->sumRevenueInPeriod($currentMonth, $user);
        $previousRevenue = $this->sumRevenueInPeriod($previousMonth, $user);

        $currentAppointments = $this->countAppointmentsInPeriod($currentMonth, $user);
        $previousAppointments = $this->countAppointmentsInPeriod($previousMonth, $user);

        return [
            'clients' => $this->buildTrend($currentClients, $previousClients),
            'prospects' => $this->buildTrend($currentProspects, $previousProspects),
            'transactions' => $this->buildTrend($currentTransactions, $previousTransactions),
            'sales' => $this->buildTrend($currentSales, $previousSales),
            'revenue' => $this->buildTrend($currentRevenue, $previousRevenue),
            'appointments' => $this->buildTrend($currentAppointments, $previousAppointments),
        ];
    }

    /**
     * Compte les clients sur une période.
     */
    protected function countClientsInPeriod(array $period, User $user, ?string $status = null): int
    {
        $query = Client::query()
            ->whereBetween('created_at', $period)
            ->tap(fn (Builder $q) => $this->applyUserScope($q, ['commercial_id' => null], $user, 'assigned_to', 'created_by'));

        if ($status) {
            $query->where('status', $status);
        }

        return $query->count();
    }

    /**
     * Compte les transactions sur une période.
     */
    protected function countTransactionsInPeriod(array $period, User $user): int
    {
        return Transaction::query()
            ->whereBetween('created_at', $period)
            ->tap(fn (Builder $q) => $this->applyUserScope($q, ['commercial_id' => null], $user, 'user_id'))
            ->count();
    }

    /**
     * Compte les ventes sur une période.
     */
    protected function countSalesInPeriod(array $period, User $user): int
    {
        return Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->whereNotNull('sold_at')
            ->whereBetween('sold_at', $period)
            ->tap(fn (Builder $q) => $this->applyUserScope($q, ['commercial_id' => null], $user, 'user_id'))
            ->count();
    }

    /**
     * Calcule le CA sur une période.
     */
    protected function sumRevenueInPeriod(array $period, User $user): float
    {
        return (float) Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->whereNotNull('sold_at')
            ->whereBetween('sold_at', $period)
            ->tap(fn (Builder $q) => $this->applyUserScope($q, ['commercial_id' => null], $user, 'user_id'))
            ->sum('sale_price');
    }

    /**
     * Compte les rendez-vous sur une période.
     */
    protected function countAppointmentsInPeriod(array $period, User $user): int
    {
        return Appointment::query()
            ->whereBetween('appointment_date', $period)
            ->tap(fn (Builder $q) => $this->applyUserScope($q, ['commercial_id' => null], $user, 'user_id'))
            ->count();
    }

    /**
     * Construit un objet tendance.
     */
    protected function buildTrend(float|int $current, float|int $previous): array
    {
        $diff = $current - $previous;
        $percent = $previous != 0 ? round(($diff / $previous) * 100, 2) : 0;

        return [
            'current' => $current,
            'previous' => $previous,
            'diff' => $diff,
            'percent' => $percent,
            'direction' => $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'flat'),
        ];
    }

    /**
     * Ventes par mois (CA + nombre de ventes).
     */
    public function getSalesByMonth(array $filters, User $user): array
    {
        [$dateFrom, $dateTo] = $this->getPeriodBounds($filters);

        $query = Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->whereNotNull('sold_at')
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user, 'sold_at'));

        $raw = $query
            ->select(
                DB::raw($this->yearColumn('sold_at').' as year'),
                DB::raw($this->monthColumn('sold_at').' as month'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(sale_price) as revenue')
            )
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        return $this->buildMonthlySeries($raw, $dateFrom, $dateTo, 'total', 'revenue');
    }

    /**
     * Nouveaux clients par mois.
     */
    public function getClientsByMonth(array $filters, User $user): array
    {
        [$dateFrom, $dateTo] = $this->getPeriodBounds($filters);

        $raw = Client::query()
            ->tap(fn (Builder $q) => $this->filterClients($q, $filters, $user))
            ->select(
                DB::raw($this->yearColumn('created_at').' as year'),
                DB::raw($this->monthColumn('created_at').' as month'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        return $this->buildMonthlySeries($raw, $dateFrom, $dateTo, 'total');
    }

    /**
     * Biens par type avec couleurs fixes.
     */
    public function getPropertiesByType(array $filters, User $user): array
    {
        $data = PropertyType::query()
            ->withCount(['properties' => function (Builder $query) use ($filters) {
                $this->filterProperties($query, $filters);
            }])
            ->orderBy('name')
            ->get()
            ->map(fn (PropertyType $type) => [
                'label' => $type->name,
                'value' => $type->properties_count,
                'color' => $this->propertyTypeColor($type->name),
            ]);

        return [
            'labels' => $data->pluck('label')->all(),
            'values' => $data->pluck('value')->all(),
            'colors' => $data->pluck('color')->all(),
        ];
    }

    /**
     * Couleur fixe pour un type de bien.
     */
    protected function propertyTypeColor(string $type): string
    {
        return match (strtolower($type)) {
            'appartement' => '#2563EB',
            'villa' => '#059669',
            'terrain' => '#D97706',
            'bureau' => '#7E22CE',
            'magasin' => '#DC2626',
            'maison' => '#0891B2',
            'duplex' => '#BE185D',
            'penthouse' => '#4338CA',
            'studio' => '#F59E0B',
            'local commercial' => '#0F766E',
            'entrepôt' => '#64748B',
            default => '#94A3B8',
        };
    }

    /**
     * Transactions par statut avec couleurs fixes.
     */
    public function getTransactionsByStatus(array $filters, User $user): array
    {
        $raw = Transaction::query()
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();

        $statusLabels = $this->transactionStatusLabels();

        $data = $raw->map(fn ($row) => [
            'label' => $statusLabels[$row->status] ?? $row->status,
            'value' => (int) $row->total,
            'color' => $this->transactionStatusColor($row->status),
        ]);

        return [
            'labels' => $data->pluck('label')->all(),
            'values' => $data->pluck('value')->all(),
            'colors' => $data->pluck('color')->all(),
        ];
    }

    /**
     * Couleur fixe pour un statut de transaction.
     */
    protected function transactionStatusColor(string $status): string
    {
        return match ($status) {
            Transaction::STATUS_VENDU => '#10B981',
            Transaction::STATUS_ANNULE => '#DC2626',
            Transaction::STATUS_NEGOCIATION => '#2563EB',
            Transaction::STATUS_RESERVATION => '#F59E0B',
            Transaction::STATUS_PAIEMENT => '#7E22CE',
            Transaction::STATUS_CONTRAT_SIGNE => '#0891B2',
            Transaction::STATUS_PROSPECT => '#94A3B8',
            default => '#64748B',
        };
    }

    /**
     * Retourne les IDs des commerciaux à analyser.
     * Essaie d'abord les utilisateurs ayant le rôle "Commercial".
     * Si aucun rôle n'est trouvé, fallback sur les utilisateurs ayant des transactions
     * dans la période afin que les graphiques fonctionnent même avec des seeders incomplets.
     */
    protected function getCommercialIdsWithFallback(array $filters, User $user): array
    {
        $roleIds = User::role('Commercial')->pluck('id')->all();

        if (! empty($roleIds)) {
            return $roleIds;
        }

        // Fallback : utilisateurs ayant des transactions dans la période filtrée.
        return Transaction::query()
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user))
            ->distinct()
            ->pluck('user_id')
            ->filter()
            ->all();
    }

    /**
     * Ventes par commercial (CA + nombre de ventes).
     * Pour un commercial : un seul résultat (lui-même).
     * Pour un admin : tous les commerciaux concernés.
     */
    public function getSalesByCommercial(array $filters, User $user): array
    {
        $query = Transaction::query()
            ->where('transactions.status', Transaction::STATUS_VENDU)
            ->whereNotNull('transactions.sold_at')
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user, 'sold_at'));

        $commercialIds = $this->isAdmin($user) && ! empty($filters['commercial_id'])
            ? [(int) $filters['commercial_id']]
            : $this->getCommercialIdsWithFallback($filters, $user);

        if (empty($commercialIds)) {
            return ['labels' => [], 'sales' => [], 'revenue' => []];
        }

        $query->whereIn('transactions.user_id', $commercialIds);

        $raw = $query
            ->join('users', 'users.id', '=', 'transactions.user_id')
            ->select(
                'users.id as user_id',
                'users.name',
                DB::raw('COUNT(transactions.id) as total'),
                DB::raw('SUM(transactions.sale_price) as revenue')
            )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('revenue')
            ->get();

        return [
            'labels' => $raw->pluck('name')->all(),
            'sales' => $raw->pluck('total')->all(),
            'revenue' => $raw->pluck('revenue')->map(fn ($v) => (float) $v)->all(),
        ];
    }

    /**
     * Top 5 commerciaux : transactions totales, signées, perdues, CA.
     */
    public function getTopCommercials(array $filters, User $user): Collection
    {
        $baseQuery = Transaction::query()
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user));

        $totals = (clone $baseQuery)
            ->select('user_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id');

        $signed = (clone $baseQuery)
            ->where('status', Transaction::STATUS_CONTRAT_SIGNE)
            ->select('user_id', DB::raw('COUNT(*) as signed_count'))
            ->groupBy('user_id');

        $lost = (clone $baseQuery)
            ->where('status', Transaction::STATUS_ANNULE)
            ->select('user_id', DB::raw('COUNT(*) as lost_count'))
            ->groupBy('user_id');

        $sales = (clone $baseQuery)
            ->where('status', Transaction::STATUS_VENDU)
            ->select('user_id', DB::raw('COUNT(*) as sales_count'), DB::raw('SUM(sale_price) as revenue'))
            ->groupBy('user_id');

        $results = User::whereIn('id', $this->getCommercialIdsWithFallback($filters, $user))
            ->leftJoinSub($totals, 'totals', fn ($join) => $join->on('users.id', '=', 'totals.user_id'))
            ->leftJoinSub($signed, 'signed', fn ($join) => $join->on('users.id', '=', 'signed.user_id'))
            ->leftJoinSub($lost, 'lost', fn ($join) => $join->on('users.id', '=', 'lost.user_id'))
            ->leftJoinSub($sales, 'sales', fn ($join) => $join->on('users.id', '=', 'sales.user_id'))
            ->select(
                'users.id',
                'users.name',
                DB::raw('COALESCE(totals.total, 0) as total_transactions'),
                DB::raw('COALESCE(signed.signed_count, 0) as signed_transactions'),
                DB::raw('COALESCE(lost.lost_count, 0) as lost_transactions'),
                DB::raw('COALESCE(sales.sales_count, 0) as sales_count'),
                DB::raw('COALESCE(sales.revenue, 0) as revenue')
            )
            ->when($this->isAdmin($user) && ! empty($filters['commercial_id']), fn (Builder $query) => $query->where('users.id', (int) $filters['commercial_id']))
            ->when(! $this->isAdmin($user), fn (Builder $query) => $query->where('users.id', $user->id))
            ->where(function ($query) {
                $query->whereNotNull('totals.total')
                    ->orWhereNotNull('sales.sales_count');
            })
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $currentMonth = [now()->startOfMonth(), now()->endOfMonth()];
        $previousMonth = [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $trends = [];
        foreach ($results->pluck('id') as $commercialId) {
            $currentRevenue = $this->sumRevenueForCommercial((int) $commercialId, $currentMonth, $user);
            $previousRevenue = $this->sumRevenueForCommercial((int) $commercialId, $previousMonth, $user);
            $trends[$commercialId] = $this->buildTrend($currentRevenue, $previousRevenue);
        }

        return $results->map(fn ($row) => (object) [
            'id' => $row->id,
            'name' => $row->name,
            'total_transactions' => (int) $row->total_transactions,
            'signed_transactions' => (int) $row->signed_transactions,
            'lost_transactions' => (int) $row->lost_transactions,
            'sales_count' => (int) $row->sales_count,
            'revenue' => (float) $row->revenue,
            'revenue_trend' => $trends[$row->id] ?? $this->buildTrend(0, 0),
        ]);
    }

    /**
     * CA d'un commercial sur une période donnée.
     */
    protected function sumRevenueForCommercial(int $commercialId, array $period, User $user): float
    {
        return (float) Transaction::query()
            ->where('status', Transaction::STATUS_VENDU)
            ->whereNotNull('sold_at')
            ->whereBetween('sold_at', $period)
            ->where('user_id', $commercialId)
            ->sum('sale_price');
    }

    /**
     * Statistiques des biens par type : disponibles, réservés, vendus.
     */
    public function getPropertyStats(array $filters, User $user): Collection
    {
        [$dateFrom, $dateTo] = $this->getPeriodBounds($filters);

        $availableId = PropertyStatus::where('code', 'available')->value('id');
        $reservedId = PropertyStatus::where('code', 'reserved')->value('id');
        $soldId = PropertyStatus::where('code', 'sold')->value('id');

        return PropertyType::query()
            ->select('property_types.id', 'property_types.name')
            ->selectRaw('SUM(CASE WHEN properties.property_status_id = ? THEN 1 ELSE 0 END) as available', [$availableId ?? 0])
            ->selectRaw('SUM(CASE WHEN properties.property_status_id = ? THEN 1 ELSE 0 END) as reserved', [$reservedId ?? 0])
            ->selectRaw('SUM(CASE WHEN properties.property_status_id = ? THEN 1 ELSE 0 END) as sold', [$soldId ?? 0])
            ->leftJoin('properties', function ($join) use ($dateFrom, $dateTo) {
                $join->on('properties.property_type_id', '=', 'property_types.id')
                    ->when($dateFrom, fn ($j) => $j->whereDate('properties.created_at', '>=', $dateFrom))
                    ->when($dateTo, fn ($j) => $j->whereDate('properties.created_at', '<=', $dateTo));
            })
            ->groupBy('property_types.id', 'property_types.name')
            ->orderBy('property_types.name')
            ->get()
            ->map(fn ($row) => (object) [
                'type' => $row->name,
                'available' => (int) $row->available,
                'reserved' => (int) $row->reserved,
                'sold' => (int) $row->sold,
            ]);
    }

    /**
     * Statistiques des transactions par statut : nombre et montant total.
     */
    public function getTransactionStats(array $filters, User $user): Collection
    {
        $statusLabels = $this->transactionStatusLabels();

        $orderedStatuses = [
            Transaction::STATUS_PROSPECT,
            Transaction::STATUS_NEGOCIATION,
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
            Transaction::STATUS_VENDU,
            Transaction::STATUS_ANNULE,
        ];

        $rows = Transaction::query()
            ->tap(fn (Builder $q) => $this->filterTransactions($q, $filters, $user))
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(sale_price) as total_amount'))
            ->groupBy('status')
            ->get();

        return $rows
            ->sortBy(fn ($row) => array_search($row->status, $orderedStatuses, true) ?: PHP_INT_MAX)
            ->values()
            ->map(fn ($row) => (object) [
                'status' => $statusLabels[$row->status] ?? $row->status,
                'count' => (int) $row->count,
                'total_amount' => (float) ($row->total_amount ?? 0),
            ]);
    }

    /**
     * Construit une série mensuelle (labels + datasets) à partir de données agrégées.
     * Si les bornes ne sont pas fournies, elles sont déduites des données brutes.
     */
    protected function buildMonthlySeries(Collection $raw, ?Carbon $dateFrom, ?Carbon $dateTo, string $countKey, ?string $amountKey = null): array
    {
        $empty = ['labels' => [], 'counts' => []];
        if ($amountKey) {
            $empty['amounts'] = [];
        }

        // Déterminer les bornes à partir des données si elles ne sont pas fournies.
        if ($dateFrom === null || $dateTo === null) {
            if ($raw->isEmpty()) {
                return $empty;
            }

            $minKey = $raw->min(fn ($row) => sprintf('%04d-%02d', $row->year, $row->month));
            $maxKey = $raw->max(fn ($row) => sprintf('%04d-%02d', $row->year, $row->month));

            $dateFrom = $dateFrom ?? Carbon::createFromFormat('Y-m', $minKey)->startOfMonth();
            $dateTo = $dateTo ?? Carbon::createFromFormat('Y-m', $maxKey)->endOfMonth();
        }

        $months = [];
        $labels = [];
        $counts = [];
        $amounts = [];

        $current = $dateFrom->copy()->startOfMonth();
        $end = $dateTo->copy()->startOfMonth();

        // On limite à 12 mois maximum pour garder les graphiques lisibles.
        $monthsCount = 0;
        while ($current <= $end && $monthsCount < 12) {
            $key = $current->format('Y-m');
            $label = $current->translatedFormat('M Y');
            $months[$key] = ['label' => $label, $countKey => 0];
            if ($amountKey) {
                $months[$key][$amountKey] = 0;
            }
            $current->addMonth();
            $monthsCount++;
        }

        foreach ($raw as $row) {
            $key = sprintf('%04d-%02d', $row->year, $row->month);
            if (isset($months[$key])) {
                $months[$key][$countKey] = (int) $row->total;
                if ($amountKey) {
                    $months[$key][$amountKey] = (float) $row->revenue;
                }
            }
        }

        foreach ($months as $data) {
            $labels[] = $data['label'];
            $counts[] = $data[$countKey];
            if ($amountKey) {
                $amounts[] = $data[$amountKey];
            }
        }

        $result = [
            'labels' => $labels,
            'counts' => $counts,
        ];

        if ($amountKey) {
            $result['amounts'] = $amounts;
        }

        return $result;
    }

    /**
     * Expression SQL pour extraire l'année d'une colonne, compatible MySQL et SQLite.
     */
    protected function yearColumn(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y', {$column})"
            : "YEAR({$column})";
    }

    /**
     * Expression SQL pour extraire le mois d'une colonne, compatible MySQL et SQLite.
     */
    protected function monthColumn(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%m', {$column})"
            : "MONTH({$column})";
    }

    /**
     * Libellés des statuts de transaction.
     */
    protected function transactionStatusLabels(): array
    {
        return [
            Transaction::STATUS_PROSPECT => 'Prospect',
            Transaction::STATUS_NEGOCIATION => 'Négociation',
            Transaction::STATUS_RESERVATION => 'Réservation',
            Transaction::STATUS_CONTRAT_SIGNE => 'Contrat signé',
            Transaction::STATUS_PAIEMENT => 'Paiement',
            Transaction::STATUS_VENDU => 'Vendu',
            Transaction::STATUS_ANNULE => 'Annulé',
        ];
    }
}
