@extends('layouts.admin-pro')

@section('page-eyebrow', 'Analyse')
@section('page-title', 'Reporting')

@section('content')
<div class="reports-index-page" x-data="reportingApp()" x-init="initCharts()">
    <div class="container-fluid py-4">
        {{-- Filtres --}}
        <div class="filters-card">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label>Période rapide</label>
                    <div class="btn-group w-100" role="group">
                        <button type="submit" name="period" value="this_month" class="btn btn-outline-primary {{ request('period') === 'this_month' ? 'active' : '' }}">Ce mois</button>
                        <button type="submit" name="period" value="this_quarter" class="btn btn-outline-primary {{ request('period') === 'this_quarter' ? 'active' : '' }}">Ce trimestre</button>
                        <button type="submit" name="period" value="this_year" class="btn btn-outline-primary {{ request('period') === 'this_year' ? 'active' : '' }}">Cette année</button>
                        <button type="submit" name="period" value="all" class="btn btn-outline-primary {{ request('period') === 'all' || !request('period') ? 'active' : '' }}">Tout</button>
                    </div>
                </div>

                <div class="col-md-2">
                    <label>Du</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>

                <div class="col-md-2">
                    <label>Au</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>

                @if(auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']))
                <div class="col-md-2">
                    <label>Commercial</label>
                    <select name="commercial_id" class="form-select">
                        <option value="">Tous les commerciaux</option>
                        @foreach($commercials as $commercial)
                            <option value="{{ $commercial->id }}" {{ ($filters['commercial_id'] ?? '') == $commercial->id ? 'selected' : '' }}>
                                {{ $commercial->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="col-md-{{ auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']) ? '2' : '4' }} d-flex gap-2">
                    <button type="submit" class="btn-filter flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('reports.index') }}" class="btn-filter flex-fill text-center"><i class="bi bi-x-circle"></i></a>
                </div>
            </form>

            @if($filters['date_from'] || $filters['date_to'])
            <div class="mt-2 small text-muted">
                <i class="ri-calendar-line me-1"></i>
                Période sélectionnée :
                <strong>{{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Début' }} — {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Aujourd\'hui' }}</strong>
            </div>
            @endif
        </div>

        {{-- KPIs --}}
        <div class="row g-3 mb-4">
            @php
                $kpiConfig = [
                    'revenue' => ['label' => "Chiffre d'affaires", 'icon' => 'ri-money-cny-circle-line', 'color' => '#2563EB', 'prefix' => '', 'suffix' => ' DH', 'decimals' => 0, 'trend' => 'revenue'],
                    'total_clients' => ['label' => 'Clients', 'icon' => 'ri-user-line', 'color' => '#2563EB', 'trend' => 'clients'],
                    'total_prospects' => ['label' => 'Prospects', 'icon' => 'ri-user-search-line', 'color' => '#D97706', 'trend' => 'prospects'],
                    'available_properties' => ['label' => 'Biens disponibles', 'icon' => 'ri-home-line', 'color' => '#059669', 'trend' => null],
                    'total_transactions' => ['label' => 'Transactions', 'icon' => 'ri-exchange-line', 'color' => '#7E22CE', 'trend' => 'transactions'],
                    'total_sales' => ['label' => 'Ventes', 'icon' => 'ri-checkbox-circle-line', 'color' => '#10B981', 'trend' => 'sales'],
                    'total_appointments' => ['label' => 'Rendez-vous', 'icon' => 'ri-calendar-event-line', 'color' => '#4338CA', 'trend' => 'appointments'],
                    'conversion_rate' => ['label' => 'Taux de conversion', 'icon' => 'ri-line-chart-line', 'color' => '#BE185D', 'suffix' => '%', 'decimals' => 2, 'trend' => null],
                ];
            @endphp

            @foreach($kpiConfig as $key => $config)
            @php
                $value = $kpis[$key];
                $trend = $config['trend'] ? ($trends[$config['trend']] ?? null) : null;
            @endphp
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 kpi-card" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="kpi-icon flex-shrink-0" style="color:{{ $config['color'] }}; background:{{ $config['color'] }}15;">
                            <i class="{{ $config['icon'] }} fs-4"></i>
                        </div>
                        <div class="flex-grow-1 min-width-0">
                            <div class="text-muted small kpi-label">{{ $config['label'] }}</div>
                            <div class="h4 mb-0 fw-bold kpi-value text-dark">
                                {{ number_format($value, $config['decimals'] ?? 0, ',', ' ') }}{{ $config['suffix'] ?? '' }}
                            </div>
                            @if($trend)
                            <div class="small kpi-trend {{ $trend['direction'] === 'up' ? 'text-success' : ($trend['direction'] === 'down' ? 'text-danger' : 'text-muted') }}">
                                @if($trend['direction'] === 'up')
                                    <i class="ri-arrow-up-line"></i>
                                @elseif($trend['direction'] === 'down')
                                    <i class="ri-arrow-down-line"></i>
                                @else
                                    <i class="ri-subtract-line"></i>
                                @endif
                                {{ $trend['diff'] > 0 ? '+' : '' }}{{ number_format($trend['diff'], 0, ',', ' ') }} ce mois
                                <span class="text-muted">({{ $trend['percent'] > 0 ? '+' : '' }}{{ number_format($trend['percent'], 1, ',', ' ') }}%)</span>
                            </div>
                            @else
                            <div class="small kpi-trend text-muted">—</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Graphiques principaux : CA + Ventes mensuelles --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Chiffre d'affaires mensuel</h6>
                        <div class="chart-container">
                            <canvas id="salesByMonthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Nouveaux clients par mois</h6>
                        <div class="chart-container">
                            <canvas id="clientsByMonthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Répartition : Biens par type + Transactions par statut --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Répartition des biens par type</h6>
                        <div class="chart-container">
                            <canvas id="propertiesByTypeChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Transactions par statut</h6>
                        <div class="chart-container">
                            <canvas id="transactionsByStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Top commerciaux + Stats biens --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Top 5 commerciaux</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Commercial</th>
                                        <th class="text-center">Transactions</th>
                                        <th class="text-center">Ventes</th>
                                        <th class="text-end">CA</th>
                                        <th class="text-center">Progression</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topCommercials as $row)
                                    <tr>
                                        <td class="fw-medium">{{ $row->name }}</td>
                                        <td class="text-center">{{ number_format($row->total_transactions, 0, ',', ' ') }}</td>
                                        <td class="text-center">{{ number_format($row->sales_count, 0, ',', ' ') }}</td>
                                        <td class="text-end fw-medium">{{ number_format($row->revenue, 0, ',', ' ') }} DH</td>
                                        <td class="text-center">
                                            @if($row->revenue_trend['direction'] === 'up')
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="ri-arrow-up-line"></i> {{ number_format($row->revenue_trend['percent'], 1, ',', ' ') }}%
                                                </span>
                                            @elseif($row->revenue_trend['direction'] === 'down')
                                                <span class="badge bg-danger-subtle text-danger">
                                                    <i class="ri-arrow-down-line"></i> {{ number_format($row->revenue_trend['percent'], 1, ',', ' ') }}%
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">Aucune donnée disponible.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Statistiques des biens</h6>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Type</th>
                                        <th class="text-center">Dispo</th>
                                        <th class="text-center">Réserv</th>
                                        <th class="text-center">Vendu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $hasPropertyData = false; @endphp
                                    @forelse($propertyStats as $row)
                                        @if($row->available > 0 || $row->reserved > 0 || $row->sold > 0)
                                            @php $hasPropertyData = true; @endphp
                                            <tr>
                                                <td class="fw-medium">{{ $row->type }}</td>
                                                <td class="text-center">{{ number_format($row->available, 0, ',', ' ') }}</td>
                                                <td class="text-center">{{ number_format($row->reserved, 0, ',', ' ') }}</td>
                                                <td class="text-center">{{ number_format($row->sold, 0, ',', ' ') }}</td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Aucune donnée disponible.</td>
                                        </tr>
                                    @endforelse
                                    @if($hasPropertyData === false && $propertyStats->isNotEmpty())
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Aucun bien actif dans cette période.</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ventes par commercial --}}
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <h6 class="card-title mb-3">Ventes par commercial</h6>
                        <div class="chart-container">
                            <canvas id="salesByCommercialChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Exports --}}
        @can('reporting.export')
        <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <span class="text-muted small mb-0"><i class="ri-download-2-line me-1"></i> Exporter le rapport :</span>
                <a href="{{ route('reports.export.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm">
                    <i class="ri-file-pdf-line me-1"></i> PDF
                </a>
                <a href="{{ route('reports.export.excel', request()->query()) }}" class="btn btn-outline-success btn-sm">
                    <i class="ri-file-excel-2-line me-1"></i> Excel
                </a>
            </div>
        </div>
        @endcan
    </div>

    <style>
        .reports-index-page {
            --emerald:#1F4739;
            --emerald-2:#2A5C4A;
            --porcelain:#F6F6F3;
            --card:#FFFFFF;
            --gold:#C9A227;
            --gold-light:#E4C766;
            --clay:#B5533C;
            --text:#1C2420;
            --text-muted:#6B756E;
            --line:#E4E4DE;
        }

        .reports-index-page .filters-card {
            border:1px solid var(--line);
            border-radius:14px;
            background:var(--card);
            padding:18px 20px;
            margin-bottom:20px;
        }

        .reports-index-page .filters-card label {
            font-size:.75rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:.03em;
            color:var(--text-muted);
            margin-bottom:4px;
        }

        .reports-index-page .form-control,
        .reports-index-page .form-select {
            border:1px solid var(--line);
            border-radius:10px;
            padding:9px 12px;
            font-size:.88rem;
            background:var(--porcelain);
            color:var(--text);
        }

        .reports-index-page .form-control:focus,
        .reports-index-page .form-select:focus {
            border-color:var(--gold);
            box-shadow:0 0 0 3px rgba(201,162,39,.15);
            background:#fff;
        }

        .reports-index-page .btn-filter {
            border:1px solid var(--line);
            border-radius:10px;
            color:var(--text-muted);
            font-size:.85rem;
            padding:9px 16px;
            background:#fff;
            font-weight:600;
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:6px;
        }

        .reports-index-page .btn-filter:hover {
            border-color:var(--emerald);
            color:var(--emerald);
        }

        .form-label { font-size: .8rem; }
        .card-title { font-size: .95rem; font-weight: 600; color: var(--ink); }
        .chart-container { height: 280px; position: relative; }
        .chart-container canvas { width: 100% !important; height: 100% !important; }
        .kpi-card { transition: transform .15s ease, box-shadow .15s ease; }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08) !important; }
        .kpi-icon {
            width: 44px; height: 44px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
        }
        .kpi-label { font-size: .78rem; font-weight: 500; }
        .kpi-value { font-size: 1.35rem; letter-spacing: -0.01em; }
        .kpi-trend { font-size: .75rem; font-weight: 500; margin-top: 2px; }
        .table thead th { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; color: var(--ink-muted); }
        .table td { font-size: .85rem; color: var(--ink); }
        .badge { font-size: .75rem; font-weight: 500; }
        .bg-success-subtle { background-color: #D1FAE5 !important; }
        .bg-danger-subtle { background-color: #FEE2E2 !important; }
        .bg-secondary-subtle { background-color: #F1F5F9 !important; }
    </style>

    <script>
    function reportingApp() {
        return {
            charts: {},
            initCharts() {
                this.initSalesByMonthChart();
                this.initClientsByMonthChart();
                this.initPropertiesByTypeChart();
                this.initTransactionsByStatusChart();
                this.initSalesByCommercialChart();
            },
            initSalesByMonthChart() {
                const ctx = document.getElementById('salesByMonthChart').getContext('2d');
                this.charts.salesByMonth = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: @json($salesByMonth['labels']),
                        datasets: [
                            {
                                label: 'CA (DH)',
                                data: @json($salesByMonth['amounts']),
                                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                                borderColor: 'rgba(37, 99, 235, 1)',
                                borderWidth: 0,
                                borderRadius: 4,
                                yAxisID: 'y'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return new Intl.NumberFormat('fr-FR').format(context.raw) + ' DH';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { callback: (v) => new Intl.NumberFormat('fr-FR').format(v) } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            },
            initClientsByMonthChart() {
                const ctx = document.getElementById('clientsByMonthChart').getContext('2d');
                this.charts.clientsByMonth = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: @json($clientsByMonth['labels']),
                        datasets: [{
                            label: 'Nouveaux clients',
                            data: @json($clientsByMonth['counts']),
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3,
                            pointBackgroundColor: '#059669'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } }, x: { grid: { display: false } } }
                    }
                });
            },
            initPropertiesByTypeChart() {
                const ctx = document.getElementById('propertiesByTypeChart').getContext('2d');
                this.charts.propertiesByType = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: @json($propertiesByType['labels']),
                        datasets: [{
                            data: @json($propertiesByType['values']),
                            backgroundColor: @json($propertiesByType['colors']),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 15 } } }
                    }
                });
            },
            initTransactionsByStatusChart() {
                const ctx = document.getElementById('transactionsByStatusChart').getContext('2d');
                this.charts.transactionsByStatus = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: @json($transactionsByStatus['labels']),
                        datasets: [{
                            data: @json($transactionsByStatus['values']),
                            backgroundColor: @json($transactionsByStatus['colors']),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 15 } } }
                    }
                });
            },
            initSalesByCommercialChart() {
                const ctx = document.getElementById('salesByCommercialChart').getContext('2d');
                this.charts.salesByCommercial = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: @json($salesByCommercial['labels']),
                        datasets: [
                            {
                                label: 'Ventes',
                                data: @json($salesByCommercial['sales']),
                                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                                borderColor: 'rgba(37, 99, 235, 1)',
                                borderWidth: 0,
                                borderRadius: 4,
                                yAxisID: 'y'
                            },
                            {
                                label: 'CA (DH)',
                                data: @json($salesByCommercial['revenue']),
                                type: 'line',
                                borderColor: '#D97706',
                                backgroundColor: 'rgba(217, 119, 6, 0.08)',
                                borderWidth: 2,
                                tension: 0.3,
                                pointRadius: 3,
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { beginAtZero: true, position: 'left', grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { stepSize: 1 } },
                            y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: (v) => new Intl.NumberFormat('fr-FR').format(v) } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        }
    }
    </script>
</div>
@endsection
