@extends('layouts.admin-pro')

@section('page-eyebrow', 'Vue d\'ensemble')
@section('page-title', 'Tableau de bord')

@section('content')

@if($clientDashboard ?? false)
    <div class="container-fluid py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="text-muted small">Espace client</div>
                <h3 class="mb-1">Bienvenue, {{ $user->name }}</h3>
                <p class="text-muted mb-0">Découvrez les biens actuellement disponibles.</p>
            </div>
            <a href="{{ route('public.properties.index') }}" class="btn btn-primary">Voir tous les biens</a>
        </div>

        <div class="row g-4">
            @forelse($properties as $property)
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden">
                        @if($property->coverImage)
                            <img src="{{ $property->coverImage->url }}" alt="{{ $property->title }}" style="height:210px;object-fit:cover">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height:210px"><i class="ri-home-4-line fs-1 text-muted"></i></div>
                        @endif
                        <div class="card-body">
                            <div class="small text-muted mb-2">{{ $property->phase?->project?->label }} · {{ $property->propertyType?->name }}</div>
                            <h5>{{ $property->title }}</h5>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <strong>{{ format_money($property->price, 0) }}</strong>
                                <span class="small text-muted">{{ number_format((float) $property->surface, 0, ',', ' ') }} m²</span>
                            </div>
                            <a href="{{ route('public.properties.show', $property->reference) }}" class="btn btn-outline-primary w-100 mt-3">Détails et demande de visite</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">Aucun bien publié pour le moment.</div></div></div>
            @endforelse
        </div>
    </div>
@else

@php
if (! function_exists('dashboard_statusBadge')) {
function dashboard_statusBadge($value, $type) {
    $value = strtolower($value);
    $colors = [
        'client' => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Client'],
        'prospect' => ['bg' => '#DBEAFE', 'text' => '#2563EB', 'label' => 'Prospect'],
        'vendu' => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Vendu'],
        'annule' => ['bg' => '#FEE2E2', 'text' => '#DC2626', 'label' => 'Annulé'],
        'negociation' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Négociation'],
        'reservation' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Réservation'],
        'contrat_signe' => ['bg' => '#DBEAFE', 'text' => '#2563EB', 'label' => 'Contrat signé'],
        'paiement' => ['bg' => '#E0E7FF', 'text' => '#4338CA', 'label' => 'Paiement'],
        'effectué' => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Effectué'],
        'planifié' => ['bg' => '#DBEAFE', 'text' => '#2563EB', 'label' => 'Planifié'],
        'confirmé' => ['bg' => '#E0E7FF', 'text' => '#4338CA', 'label' => 'Confirmé'],
        'reporté' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Reporté'],
        'annulé' => ['bg' => '#FEE2E2', 'text' => '#DC2626', 'label' => 'Annulé'],
        'terminée' => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Terminée'],
        'en cours' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'En cours'],
        'à faire' => ['bg' => '#DBEAFE', 'text' => '#2563EB', 'label' => 'À faire'],
        'haute' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Haute'],
        'urgente' => ['bg' => '#FEE2E2', 'text' => '#DC2626', 'label' => 'Urgente'],
        'normale' => ['bg' => '#E2E8F0', 'text' => '#475569', 'label' => 'Normale'],
        'faible' => ['bg' => '#F1F5F9', 'text' => '#64748B', 'label' => 'Faible'],
    ];

    $style = $colors[$value] ?? ['bg' => '#F1F5F9', 'text' => '#64748B', 'label' => ucfirst($value)];

    return '<span class="badge" style="background-color:' . $style['bg'] . '; color:' . $style['text'] . '; font-weight:500; font-size:.75rem;">' . e($style['label']) . '</span>';
}
}

if (! function_exists('dashboard_inquiryTypeLabel')) {
function dashboard_inquiryTypeLabel($type): string {
    return match ($type) {
        'contact' => 'Contact',
        'visit' => 'Visite',
        'info_project' => 'Info projet',
        'info_property' => 'Info bien',
        default => ucfirst($type),
    };
}
}

if (! function_exists('dashboard_inquiryStatusBadge')) {
function dashboard_inquiryStatusBadge($status): string {
    $colors = [
        'new' => ['bg' => '#DBEAFE', 'text' => '#2563EB', 'label' => 'Nouveau'],
        'contacted' => ['bg' => '#E0E7FF', 'text' => '#4338CA', 'label' => 'Contacté'],
        'in_progress' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'En cours'],
        'processed' => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Traité'],
        'cancelled' => ['bg' => '#FEE2E2', 'text' => '#DC2626', 'label' => 'Annulé'],
    ];

    $style = $colors[$status] ?? ['bg' => '#F1F5F9', 'text' => '#64748B', 'label' => ucfirst($status)];

    return '<span class="badge" style="background-color:' . $style['bg'] . '; color:' . $style['text'] . '; font-weight:500; font-size:.75rem;">' . e($style['label']) . '</span>';
}
}
@endphp
<div class="container-fluid py-4">
    @if($hasConfiguredWidgets)
        {{-- Widgets configurés dynamiquement --}}
        <div class="row g-3 mb-4">
            @foreach($widgets as $widget)
                @include('dashboard-widgets._widget', ['widget' => $widget])
            @endforeach
        </div>
    @else
        {{-- Fallback : KPIs codés en dur --}}
        <div class="row g-3 mb-4">
            @php
                $allKpis = [
                    ['key' => 'clients', 'label' => 'Clients', 'icon' => 'ri-user-line', 'color' => '#2563EB', 'route' => route('clients.index')],
                    ['key' => 'prospects', 'label' => 'Prospects', 'icon' => 'ri-user-search-line', 'color' => '#D97706', 'route' => route('clients.index')],
                    ['key' => 'properties', 'label' => 'Biens', 'icon' => 'ri-home-line', 'color' => '#059669', 'route' => route('properties.index')],
                    ['key' => 'transactions', 'label' => 'Transactions', 'icon' => 'ri-exchange-line', 'color' => '#7E22CE', 'route' => route('transactions.index')],
                    ['key' => 'revenue', 'label' => 'Chiffre d\'affaires', 'icon' => 'ri-money-dirham-circle-line', 'color' => '#B45309', 'route' => route('transactions.index')],
                    ['key' => 'sales', 'label' => 'Ventes', 'icon' => 'ri-checkbox-circle-line', 'color' => '#0891B2', 'route' => route('transactions.index')],
                    ['key' => 'appointments', 'label' => 'Rendez-vous', 'icon' => 'ri-calendar-event-line', 'color' => '#4338CA', 'route' => route('appointments.index')],
                    ['key' => 'available_properties', 'label' => 'Biens disponibles', 'icon' => 'ri-home-smile-line', 'color' => '#10B981', 'route' => route('properties.index')],
                    ['key' => 'inquiries', 'label' => 'Demandes portail', 'icon' => 'ri-mail-send-line', 'color' => '#2563EB', 'route' => route('inquiries.index')],
                ];

                if ($isAdmin) {
                    $allKpis[] = ['key' => 'users', 'label' => 'Utilisateurs', 'icon' => 'ri-team-line', 'color' => '#64748B', 'route' => route('users.index')];
                }
            @endphp

            @foreach($allKpis as $card)
            @php
                $value = $kpis[$card['key']]['value'];
                $trend = $kpis[$card['key']]['trend'];
                $trendLabel = $kpis[$card['key']]['trend_label'];
                $isMoney = $card['key'] === 'revenue';
            @endphp
            <div class="col-6 col-lg-4">
                <a href="{{ $card['route'] }}" class="text-decoration-none">
                    <div class="card border-0 shadow-sm h-100 dashboard-kpi" style="border-radius:var(--radius-lg); background:var(--surface);">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="dashboard-kpi-icon flex-shrink-0" @style(['color' => $card['color'], 'background-color' => $card['color'].'15'])>
                                <i class="{{ $card['icon'] }} fs-4"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="text-muted small dashboard-kpi-label">{{ $card['label'] }}</div>
                                <div class="h4 mb-0 fw-bold text-dark">
                                    {{ $isMoney ? format_money($value, 0) : number_format($value, 0, ',', ' ') }}
                                </div>
                                @if($trend !== null && $trend !== 0)
                                <div class="small dashboard-kpi-trend text-success">
                                    <i class="ri-arrow-up-line"></i> +{{ $isMoney ? format_money($trend, 0) : number_format($trend, 0, ',', ' ') }} {{ $trendLabel }}
                                </div>
                                @elseif($trend !== null)
                                <div class="small dashboard-kpi-trend text-muted">— {{ $trendLabel }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    @endif

    {{-- Row 1 : Rendez-vous / Tâches --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-calendar-check-line me-2 text-primary"></i>Rendez-vous du jour</h6>
                        <a href="{{ route('appointments.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Heure</th>
                                    <th>Client</th>
                                    <th>Bien</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($todayAppointments as $appointment)
                                <tr>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($appointment->start_time)->format('H:i') }}</td>
                                    <td>{{ $appointment->client?->full_name ?? 'N/A' }}</td>
                                    <td class="text-truncate" style="max-width:150px;">{{ $appointment->property?->title ?? 'N/A' }}</td>
                                    <td>{!! dashboard_statusBadge($appointment->status, 'appointment') !!}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Aucun rendez-vous aujourd'hui.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-alarm-warning-line me-2 text-danger"></i>Tâches en retard</h6>
                        <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Tâche</th>
                                    <th>Assigné à</th>
                                    <th>Échéance</th>
                                    <th>Priorité</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overdueTasks as $task)
                                <tr>
                                    <td class="text-truncate" style="max-width:180px;">{{ $task->title }}</td>
                                    <td>{{ $task->assignedUser?->name ?? 'N/A' }}</td>
                                    <td class="text-nowrap text-danger">{{ $task->due_date->format('d/m/Y H:i') }}</td>
                                    <td>{!! dashboard_statusBadge($task->priority, 'priority') !!}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Aucune tâche en retard.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2 : Dernières transactions / Derniers clients --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-exchange-dollar-line me-2 text-success"></i>Dernières transactions</h6>
                        <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Réf</th>
                                    <th>Client</th>
                                    <th>Statut</th>
                                    <th class="text-end">Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTransactions as $transaction)
                                <tr>
                                    <td><span class="mono small">{{ $transaction->reference }}</span></td>
                                    <td>{{ $transaction->client?->full_name ?? 'N/A' }}</td>
                                    <td>{!! dashboard_statusBadge(ucfirst($transaction->status), 'transaction') !!}</td>
                                    <td class="text-end fw-medium">{{ format_money($transaction->sale_price ?? 0, 0) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Aucune transaction.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-user-add-line me-2 text-info"></i>Derniers clients</h6>
                        <a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Client</th>
                                    <th>Type de bien</th>
                                    <th>Statut</th>
                                    <th>Ajouté le</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentClients as $client)
                                <tr>
                                    <td>{{ $client->full_name }}</td>
                                    <td>{{ $client->propertyType?->name ?? 'N/A' }}</td>
                                    <td>{!! dashboard_statusBadge(ucfirst($client->status), 'client') !!}</td>
                                    <td class="text-nowrap">{{ $client->created_at->format('d/m/Y') }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Aucun client.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3 : Demandes du portail public --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <h6 class="card-title mb-3"><i class="ri-mail-send-line me-2 text-primary"></i>Demandes du portail</h6>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#EFF6FF;">
                                <div class="h4 fw-bold mb-0 text-primary">{{ number_format($inquiryStats['new'], 0, ',', ' ') }}</div>
                                <div class="small text-muted">Nouvelles</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#FEF3C7;">
                                <div class="h4 fw-bold mb-0" style="color:#B45309;">{{ number_format($inquiryStats['in_progress'], 0, ',', ' ') }}</div>
                                <div class="small text-muted">En cours</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#D1FAE5;">
                                <div class="h4 fw-bold mb-0 text-success">{{ number_format($inquiryStats['processed'], 0, ',', ' ') }}</div>
                                <div class="small text-muted">Traitées</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#F1F5F9;">
                                <div class="h4 fw-bold mb-0 text-secondary">{{ number_format($inquiryStats['total'], 0, ',', ' ') }}</div>
                                <div class="small text-muted">Total</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-between small text-muted">
                        <span>{{ number_format($inquiryStats['today'], 0, ',', ' ') }} aujourd'hui</span>
                        <a href="{{ route('inquiries.index') }}" class="text-decoration-none">Voir tout</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-inbox-unarchive-line me-2 text-primary"></i>Dernières demandes</h6>
                        <a href="{{ route('inquiries.index', ['status' => 'new']) }}" class="btn btn-sm btn-outline-primary">Nouvelles demandes</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Réf</th>
                                    <th>Type</th>
                                    <th>Prospect</th>
                                    <th>Contact</th>
                                    <th>Statut</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentInquiries as $inquiry)
                                <tr>
                                    <td><span class="mono small">{{ $inquiry->reference }}</span></td>
                                    <td>
                                        <span class="badge" style="background:var(--primary-soft); color:var(--primary-dark); font-size:.7rem;">
                                            {{ dashboard_inquiryTypeLabel($inquiry->inquiry_type) }}
                                        </span>
                                    </td>
                                    <td>{{ $inquiry->client?->full_name ?? 'N/A' }}</td>
                                    <td class="small text-muted">{{ $inquiry->client?->phone ?? '—' }}</td>
                                    <td>{!! dashboard_inquiryStatusBadge($inquiry->status) !!}</td>
                                    <td class="text-end">
                                        <a href="{{ route('inquiries.show', $inquiry) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Aucune demande reçue.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 3 : Biens disponibles --}}
    <div class="row g-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0"><i class="ri-home-smile-line me-2 text-success"></i>Biens disponibles récents</h6>
                        <a href="{{ route('properties.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Réf</th>
                                    <th>Titre</th>
                                    <th>Type</th>
                                    <th class="text-end">Prix</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentProperties as $property)
                                <tr>
                                    <td><span class="mono small">{{ $property->reference }}</span></td>
                                    <td class="text-truncate" style="max-width:250px;">{{ $property->title }}</td>
                                    <td>{{ $property->propertyType?->name ?? 'N/A' }}</td>
                                    <td class="text-end fw-medium">{{ format_money($property->price, 0) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Aucun bien disponible.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($hasConfiguredWidgets)
<script type="application/json" id="dashboard-chart-widgets">@json($chartWidgets)</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chartWidgetData = document.getElementById('dashboard-chart-widgets');
        const chartWidgets = JSON.parse(chartWidgetData?.textContent ?? '[]');

        chartWidgets.forEach(widget => {
            const ctx = document.getElementById('chart-widget-' + widget.id);
            if (!ctx) return;

            const type = widget.type === 'doughnut_chart' ? 'doughnut' : (widget.type === 'line_chart' ? 'line' : 'bar');
            const colors = [
                '#2563EB', '#059669', '#D97706', '#7E22CE', '#0891B2',
                '#B45309', '#4338CA', '#10B981', '#DC2626', '#64748B'
            ];

            new Chart(ctx, {
                type: type,
                data: {
                    labels: widget.data.labels,
                    datasets: [{
                        label: widget.title,
                        data: widget.data.data,
                        backgroundColor: type === 'line' ? widget.color : colors,
                        borderColor: widget.color,
                        borderWidth: 1,
                        tension: 0.3,
                        fill: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: type === 'doughnut',
                            position: 'bottom',
                        }
                    },
                    scales: type === 'doughnut' ? {} : {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                            }
                        }
                    }
                }
            });
        });
    });
</script>
@endif

<style>
    .dashboard-kpi { transition: transform .15s ease, box-shadow .15s ease; }
    .dashboard-kpi:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08) !important; }
    .dashboard-kpi-icon {
        width: 44px; height: 44px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
    }
    .dashboard-kpi-label { font-size: .78rem; font-weight: 500; }
    .dashboard-kpi-trend { font-size: .75rem; font-weight: 500; margin-top: 2px; }
    .card-title { font-size: .95rem; font-weight: 600; color: var(--ink); }
    .table thead th { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; color: var(--ink-muted); }
    .table td { font-size: .85rem; color: var(--ink); }
    .table-hover tbody tr:hover { background-color: rgba(37, 99, 235, 0.03) !important; transition: background-color .15s ease; }
    .mono { font-family: 'JetBrains Mono', monospace; }
</style>
@endif
@endsection
