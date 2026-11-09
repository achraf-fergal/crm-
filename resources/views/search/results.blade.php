@extends('layouts.admin-pro')

@section('page-eyebrow', 'Recherche')
@section('page-title', 'Résultats pour "' . e($query) . '"')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
        <div class="card-body">
            <form action="{{ route('search') }}" method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="{{ e($query) }}" class="form-control" placeholder="Rechercher client, bien, projet, rendez-vous, demande, tâche, document..." autofocus>
                <button type="submit" class="btn btn-primary"><i class="ri-search-line"></i></button>
            </form>
        </div>
    </div>

    @if(isset($warning) && $warning)
        <div class="alert alert-warning d-flex align-items-center" role="alert">
            <i class="ri-alert-line me-2"></i>
            <div>{{ $warning }}</div>
        </div>
    @endif

    @if($clients->isEmpty() && $properties->isEmpty() && $projects->isEmpty() && $transactions->isEmpty() && $appointments->isEmpty() && $inquiries->isEmpty() && $tasks->isEmpty() && $documents->isEmpty())
        <div class="text-center py-5">
            <i class="ri-search-line" style="font-size:3rem; color:var(--ink-muted);"></i>
            <p class="text-muted mt-3">
                @if(blank($query) || mb_strlen($query) < 2)
                    Saisissez au moins 2 caractères pour lancer une recherche.
                @else
                    Aucun résultat trouvé pour "{{ e($query) }}".
                @endif
            </p>
        </div>
    @else
        <div class="row g-4">
            {{-- Clients --}}
            @if($clients->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-user-line me-2 text-primary"></i>Clients</h6>
                            <a href="{{ route('clients.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Nom</th><th>Téléphone</th><th>Statut</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($clients as $client)
                                    <tr>
                                        <td><a href="{{ route('clients.show', $client) }}" class="text-decoration-none fw-medium">{{ $client->full_name }}</a></td>
                                        <td>{{ $client->phone ?? 'N/A' }}</td>
                                        <td><span class="badge bg-light text-dark">{{ ucfirst($client->status) }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Biens --}}
            @if($properties->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-home-line me-2 text-success"></i>Biens immobiliers</h6>
                            <a href="{{ route('properties.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Titre</th><th>Type</th><th class="text-end">Prix</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($properties as $property)
                                    <tr>
                                        <td><a href="{{ route('properties.show', $property) }}" class="text-decoration-none fw-medium text-truncate d-inline-block" style="max-width:200px;">{{ $property->title }}</a></td>
                                        <td>{{ $property->propertyType?->name ?? 'N/A' }}</td>
                                        <td class="text-end fw-medium">{{ number_format($property->price, 0, ',', ' ') }} DH</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Transactions --}}
            @if($transactions->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-exchange-dollar-line me-2 text-warning"></i>Transactions</h6>
                            <a href="{{ route('transactions.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Référence</th><th>Client</th><th class="text-end">Montant</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($transactions as $transaction)
                                    <tr>
                                        <td><a href="{{ route('transactions.show', $transaction) }}" class="text-decoration-none fw-medium">{{ $transaction->reference }}</a></td>
                                        <td>{{ $transaction->client?->full_name ?? 'N/A' }}</td>
                                        <td class="text-end fw-medium">{{ number_format($transaction->sale_price ?? 0, 0, ',', ' ') }} DH</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Rendez-vous --}}
            @if($appointments->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-calendar-event-line me-2 text-info"></i>Rendez-vous</h6>
                            <a href="{{ route('appointments.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Référence</th><th>Client</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($appointments as $appointment)
                                    <tr>
                                        <td><a href="{{ route('appointments.show', $appointment) }}" class="text-decoration-none fw-medium">{{ $appointment->reference }}</a></td>
                                        <td>{{ $appointment->client?->full_name ?? 'N/A' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('d/m/Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Projets --}}
            @if($projects->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-building-line me-2 text-dark"></i>Projets</h6>
                            <a href="{{ route('projects.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Référence</th><th>Projet</th><th>Ville</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($projects as $project)
                                    <tr>
                                        <td><a href="{{ route('projects.show', $project) }}" class="text-decoration-none fw-medium">{{ $project->reference }}</a></td>
                                        <td>{{ $project->label }}</td>
                                        <td>{{ $project->city ?? 'N/A' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Demandes portail --}}
            @if($inquiries->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-mail-send-line me-2 text-primary"></i>Demandes portail</h6>
                            <a href="{{ route('inquiries.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Référence</th><th>Prospect</th><th>Statut</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($inquiries as $inquiry)
                                    <tr>
                                        <td><a href="{{ route('inquiries.show', $inquiry) }}" class="text-decoration-none fw-medium">{{ $inquiry->reference }}</a></td>
                                        <td>{{ $inquiry->client?->full_name ?? 'N/A' }}</td>
                                        <td><span class="badge bg-light text-dark">{{ ucfirst($inquiry->status) }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Tâches --}}
            @if($tasks->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-task-line me-2 text-secondary"></i>Tâches</h6>
                            <a href="{{ route('tasks.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Titre</th><th>Responsable</th><th>Échéance</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($tasks as $task)
                                    <tr>
                                        <td><a href="{{ route('tasks.show', $task) }}" class="text-decoration-none fw-medium">{{ Str::limit($task->title, 35) }}</a></td>
                                        <td>{{ $task->assignedUser?->name ?? 'N/A' }}</td>
                                        <td>{{ $task->due_date->format('d/m/Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Documents --}}
            @if($documents->isNotEmpty())
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0"><i class="ri-file-list-line me-2 text-warning"></i>Documents</h6>
                            <a href="{{ route('documents.index', ['search' => $query]) }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 table-hover">
                                <thead class="table-light">
                                    <tr><th>Titre</th><th>Catégorie</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($documents as $document)
                                    <tr>
                                        <td><a href="{{ route('documents.show', $document) }}" class="text-decoration-none fw-medium">{{ Str::limit($document->title, 35) }}</a></td>
                                        <td>{{ $document->category?->name ?? 'N/A' }}</td>
                                        <td>{{ $document->created_at->format('d/m/Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    @endif
</div>

<style>
    .card-title { font-size: .95rem; font-weight: 600; color: var(--ink); }
    .table thead th { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; color: var(--ink-muted); }
    .table td { font-size: .85rem; color: var(--ink); }
    .table-hover tbody tr:hover { background-color: rgba(37, 99, 235, 0.03) !important; transition: background-color .15s ease; }
</style>
@endsection
