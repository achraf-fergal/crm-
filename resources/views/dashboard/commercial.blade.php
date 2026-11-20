@extends('layouts.admin-pro')

@section('page-eyebrow', 'Espace commercial')
@section('page-title', 'Mon activité')

@section('content')
<style>
    .stat-icon {
        width: 46px;
        height: 46px;
        border-radius: .75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .stat-icon-blue { color: #2563EB; background: #DBEAFE; }
    .stat-icon-purple { color: #7C3AED; background: #EDE9FE; }
    .stat-icon-amber { color: #D97706; background: #FEF3C7; }
    .stat-icon-green { color: #059669; background: #D1FAE5; }
    .stat-icon-cyan { color: #0891B2; background: #CFFAFE; }
    .stat-icon-gold { color: #D97706; background: #FEF3C7; }
</style>
<div class="container-fluid py-4">
    @if(isset($pendingAcquisitionsCount) && $pendingAcquisitionsCount > 0)
        <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 mb-4 rounded-3" role="alert">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center justify-content-center bg-warning text-dark rounded-circle" style="width:44px; height:44px; font-size:1.35rem;">
                    <i class="ri-shield-check-line"></i>
                </span>
                <div>
                    <div class="fw-bold fs-6 text-dark">
                        {{ $pendingAcquisitionsCount }} demande(s) d'achat / réservation en attente de validation commerciale
                    </div>
                    <div class="small text-muted">
                        Donnez votre accord (<strong>موافق</strong>) ou refusez (<strong>غير موافق</strong>) pour activer la génération des contrats.
                    </div>
                </div>
            </div>
            <a href="{{ route('commercial.acquisitions.index') }}" class="btn btn-warning fw-bold px-3 py-2 shadow-sm">
                <i class="ri-check-line me-1"></i>Examiner et donner l'autorisation
            </a>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">Bonjour {{ $user->name }}</h4>
            <p class="text-muted mb-0">Voici vos clients, rendez-vous, tâches, biens et autorisations d'acquisition.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('commercial.acquisitions.index') }}" class="btn btn-outline-success">
                <i class="ri-shield-check-line me-1"></i>Validations Achats / Réservations
            </a>
            @can('clients.create')
                <a href="{{ route('clients.create') }}" class="btn btn-primary"><i class="ri-user-add-line me-1"></i>Nouveau client</a>
            @endcan
            @can('appointments.create')
                <a href="{{ route('appointments.create') }}" class="btn btn-outline-primary"><i class="ri-calendar-event-line me-1"></i>Nouveau rendez-vous</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
@foreach([
    ['label' => 'Mes clients', 'count' => $clientCount, 'icon' => 'ri-contacts-line', 'theme' => 'blue', 'url' => route('clients.index')],
    ['label' => 'Mes rendez-vous à venir', 'count' => $appointmentCount, 'icon' => 'ri-calendar-check-line', 'theme' => 'purple', 'url' => route('appointments.index')],
    ['label' => 'Mes tâches ouvertes', 'count' => $taskCount, 'icon' => 'ri-task-line', 'theme' => 'amber', 'url' => route('tasks.index')],
    ['label' => 'Validations d\'achats', 'count' => $pendingAcquisitionsCount ?? 0, 'icon' => 'ri-shield-check-line', 'theme' => 'gold', 'url' => route('commercial.acquisitions.index')],
    ['label' => 'Mes demandes', 'count' => $inquiryCount, 'icon' => 'ri-mail-send-line', 'theme' => 'cyan', 'url' => route('inquiries.index')],
] as $stat)
            <div class="col-6 col-xl">
                <a href="{{ $stat['url'] ?? '#' }}" class="text-decoration-none">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon stat-icon-{{ $stat['theme'] }}">
                                <i class="{{ $stat['icon'] }} fs-4"></i>
                            </span>
                            <div><div class="text-muted small">{{ $stat['label'] }}</div><div class="fs-4 fw-bold text-dark">{{ $stat['count'] }}</div></div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">Mes prochains rendez-vous</h5>
                    @can('appointments.view')<a href="{{ route('appointments.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Date</th><th>Client</th><th>Bien</th></tr></thead>
                        <tbody>
                        @forelse($appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date?->format('d/m/Y') }}<div class="small text-muted">{{ $appointment->start_time }}</div></td>
                                <td>{{ $appointment->client?->full_name ?? '—' }}</td>
                                <td>{{ $appointment->property?->reference ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">Aucun rendez-vous à venir.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">Mes tâches</h5>
                    @can('tasks.view')<a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
                </div>
                <div class="list-group list-group-flush">
                    @forelse($tasks as $task)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-3 py-3">
                            <div><div class="fw-semibold">{{ $task->title }}</div><div class="small text-muted">{{ $task->due_date?->format('d/m/Y H:i') ?? 'Sans échéance' }}</div></div>
                            <span class="badge text-bg-light">{{ ucfirst($task->status) }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">Aucune tâche ouverte.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">Mes clients récents</h5>
                    @can('clients.view')<a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
                </div>
                <div class="list-group list-group-flush">
                    @forelse($clients as $client)
                        <a href="{{ route('clients.show', $client) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                            <span class="fw-semibold">{{ $client->full_name }}</span><span class="text-muted small">{{ $client->phone }}</span>
                        </a>
                    @empty
                        <div class="text-center text-muted py-4">Aucun client attribué pour le moment.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">Biens de mes projets</h5>
                    @can('properties.view')<a href="{{ route('properties.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
                </div>
                <div class="list-group list-group-flush">
                    @forelse($properties as $property)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-3 py-3">
                            <div><div class="fw-semibold">{{ $property->title }}</div><div class="small text-muted">{{ $property->reference }} · {{ $property->phase?->project?->label }}</div></div>
                            <span class="badge text-bg-light">{{ $property->propertyStatus?->name ?? '—' }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">Aucun bien attribué à vos projets.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">Demandes qui me sont attribuées</h5>
                    @can('inquiries.view')<a href="{{ route('inquiries.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
                </div>
                <div class="list-group list-group-flush">
                    @forelse($inquiries as $inquiry)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-3 py-3">
                            <div><div class="fw-semibold">{{ $inquiry->subject }}</div><div class="small text-muted">{{ $inquiry->client?->full_name ?? '—' }} · {{ $inquiry->reference }}</div></div>
                            <span class="badge text-bg-light">{{ ucfirst($inquiry->status) }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">Aucune demande attribuée pour le moment.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
