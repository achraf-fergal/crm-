@extends('layouts.admin-pro')

@section('page-eyebrow', 'Analyse')
@section('page-title', 'Rapport clients actifs / inactifs')

@section('content')
<div class="container-fluid py-4">

    {{-- Filtres --}}
    <form method="GET" action="{{ route('reports.clients') }}" class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-end gap-3">
                <div>
                    <label class="form-label text-muted small mb-1">Période rapide</label>
                    <div class="btn-group" role="group">
                        <button type="submit" name="period" value="this_month" class="btn btn-outline-primary {{ request('period') === 'this_month' ? 'active' : '' }}">Ce mois</button>
                        <button type="submit" name="period" value="this_quarter" class="btn btn-outline-primary {{ request('period') === 'this_quarter' ? 'active' : '' }}">Ce trimestre</button>
                        <button type="submit" name="period" value="this_year" class="btn btn-outline-primary {{ request('period') === 'this_year' ? 'active' : '' }}">Cette année</button>
                        <button type="submit" name="period" value="all" class="btn btn-outline-primary {{ request('period') === 'all' || !request('period') ? 'active' : '' }}">Tout</button>
                    </div>
                </div>

                <div>
                    <label for="date_from" class="form-label text-muted small mb-1">Du</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
                </div>

                <div>
                    <label for="date_to" class="form-label text-muted small mb-1">Au</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
                </div>

                @if(auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']))
                <div style="min-width:200px;">
                    <label for="commercial_id" class="form-label text-muted small mb-1">Commercial</label>
                    <select id="commercial_id" name="commercial_id" class="form-select form-select-sm">
                        <option value="">Tous les commerciaux</option>
                        @foreach($commercials as $commercial)
                            <option value="{{ $commercial->id }}" {{ ($filters['commercial_id'] ?? '') == $commercial->id ? 'selected' : '' }}>
                                {{ $commercial->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div style="min-width:140px;">
                    <label for="status" class="form-label text-muted small mb-1">Statut commercial</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="prospect" {{ ($filters['status'] ?? '') === 'prospect' ? 'selected' : '' }}>Prospect</option>
                        <option value="client" {{ ($filters['status'] ?? '') === 'client' ? 'selected' : '' }}>Client</option>
                    </select>
                </div>

                <div style="min-width:140px;">
                    <label for="is_active" class="form-label text-muted small mb-1">Activité</label>
                    <select id="is_active" name="is_active" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="1" {{ ($filters['is_active'] ?? '') === true || ($filters['is_active'] ?? '') === 1 || ($filters['is_active'] ?? '') === '1' ? 'selected' : '' }}>Actif</option>
                        <option value="0" {{ ($filters['is_active'] ?? '') === false || ($filters['is_active'] ?? '') === 0 || ($filters['is_active'] ?? '') === '0' ? 'selected' : '' }}>Inactif</option>
                    </select>
                </div>

                <div class="ms-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel"></i>
                    </button>
                    <a href="{{ route('reports.clients') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-circle"></i>
                    </a>
                </div>
            </div>

            @if($filters['date_from'] || $filters['date_to'])
            <div class="mt-2 small text-muted">
                <i class="ri-calendar-line me-1"></i>
                Période sélectionnée :
                <strong>{{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Début' }} — {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Aujourd\'hui' }}</strong>
            </div>
            @endif
        </div>
    </form>

    {{-- KPIs --}}
    <div class="row g-3 mb-4">
        @php
            $kpiConfig = [
                'totalClients' => ['label' => 'Total clients', 'icon' => 'ri-user-line', 'color' => '#2563EB'],
                'activeClients' => ['label' => 'Clients actifs', 'icon' => 'ri-user-follow-line', 'color' => '#10B981'],
                'inactiveClients' => ['label' => 'Clients inactifs', 'icon' => 'ri-user-unfollow-line', 'color' => '#DC2626'],
                'prospectClients' => ['label' => 'Prospects', 'icon' => 'ri-user-search-line', 'color' => '#D97706'],
                'convertedClients' => ['label' => 'Clients convertis', 'icon' => 'ri-user-star-line', 'color' => '#059669'],
            ];
        @endphp

        @foreach($kpiConfig as $key => $config)
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 kpi-card" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="kpi-icon flex-shrink-0" style="color:{{ $config['color'] }}; background:{{ $config['color'] }}15;">
                        <i class="{{ $config['icon'] }} fs-4"></i>
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <div class="text-muted small kpi-label">{{ $config['label'] }}</div>
                        <div class="h4 mb-0 fw-bold kpi-value text-dark">
                            {{ number_format($$key, 0, ',', ' ') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Graphique + tableau --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <h6 class="card-title mb-3">Répartition actifs / inactifs</h6>
                    <div class="chart-container">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <h6 class="card-title mb-3">Détail des clients</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Référence</th>
                                    <th>Nom</th>
                                    <th>Téléphone</th>
                                    <th>Email</th>
                                    <th>Type recherché</th>
                                    <th>Campagne</th>
                                    <th>Statut</th>
                                    <th>Activité</th>
                                    <th>Commercial</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($clients as $client)
                                <tr>
                                    <td class="fw-medium">{{ $client->reference }}</td>
                                    <td>{{ $client->full_name }}</td>
                                    <td>{{ $client->phone }}</td>
                                    <td>{{ $client->email ?? '-' }}</td>
                                    <td>{{ $client->propertyType?->name ?? '-' }}</td>
                                    <td>{{ $client->campaign?->name ?? '-' }}</td>
                                    <td>
                                        @if($client->status === 'client')
                                            <span class="badge bg-success">Client</span>
                                        @else
                                            <span class="badge bg-warning">Prospect</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($client->is_active)
                                            <span class="badge bg-success">Actif</span>
                                        @else
                                            <span class="badge bg-secondary">Inactif</span>
                                        @endif
                                    </td>
                                    <td>{{ $client->assignedTo?->name ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">Aucun client trouvé.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $clients->links() }}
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
            <a href="{{ route('reports.clients.export.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm">
                <i class="ri-file-pdf-line me-1"></i> PDF
            </a>
            <a href="{{ route('reports.clients.export.excel', request()->query()) }}" class="btn btn-outline-success btn-sm">
                <i class="ri-file-excel-2-line me-1"></i> Excel
            </a>
        </div>
    </div>
    @endcan
</div>

<style>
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
    .table thead th { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; color: var(--ink-muted); }
    .table td { font-size: .85rem; color: var(--ink); }
    .badge { font-size: .75rem; font-weight: 500; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Actifs', 'Inactifs'],
            datasets: [{
                data: [{{ $activeClients }}, {{ $inactiveClients }}],
                backgroundColor: ['#10B981', '#DC2626'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } }
            }
        }
    });
});
</script>
@endsection
