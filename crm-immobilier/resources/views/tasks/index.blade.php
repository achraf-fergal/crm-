@extends('layouts.admin-pro')
@section('page-eyebrow', 'Gestion des tâches')
@section('page-title', 'Tâches / Rappels')

@section('content')

<style>
    .tasks-page{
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

    .tasks-page .page-header{
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-bottom:22px;
    }

    .tasks-page .page-header h1{
        font-size:1.5rem;
        font-weight:700;
        color:var(--emerald);
        margin:0;
    }

    .tasks-page .btn-add{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }

    .tasks-page .btn-add:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .tasks-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .tasks-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .tasks-page .form-control,
    .tasks-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .tasks-page .form-control:focus,
    .tasks-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .tasks-page .btn-filter{
        background:var(--emerald);
        border:none;
        color:#fff;
        border-radius:10px;
        font-weight:600;
        font-size:.87rem;
        padding:10px 18px;
    }

    .tasks-page .btn-filter:hover{
        background:var(--emerald-2);
        color:#fff;
    }

    .tasks-page .btn-clear{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.87rem;
        padding:10px 16px;
        background:#fff;
        font-weight:600;
    }

    .tasks-page .btn-clear:hover{
        border-color:var(--clay);
        color:var(--clay);
    }

    .tasks-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .tasks-page .table{
        margin-bottom:0;
    }

    .tasks-page .table thead{
        background:#f3f4f6;
    }

    .tasks-page .table thead th{
        color:#000;
        font-weight:700;
        font-size:.82rem;
        text-transform:uppercase;
        border:none;
        border-bottom:2px solid var(--gold);
        padding:14px;
    }

    .tasks-page .table tbody td{
        padding:13px;
        color:var(--text);
        vertical-align:middle;
        border-color:var(--line);
    }

    .tasks-page .table tbody tr:hover{
        background:rgba(201,162,39,.06);
    }

    .tasks-page .badge{
        border-radius:999px;
        padding:6px 10px;
        font-size:.75rem;
        font-weight:600;
    }

    .tasks-page .btn-info,
    .tasks-page .btn-warning,
    .tasks-page .btn-danger{
        border:none;
        border-radius:8px;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
    }

    .tasks-page .btn-info{
        background:#E0F2FE;
        color:#0369A1;
    }

    .tasks-page .btn-info:hover{
        background:#0369A1;
        color:#fff;
    }

    .tasks-page .btn-warning{
        background:#FEF3C7;
        color:#B45309;
    }

    .tasks-page .btn-warning:hover{
        background:#B45309;
        color:#fff;
    }

    .tasks-page .btn-danger{
        background:#F6E4DD;
        color:var(--clay);
    }

    .tasks-page .btn-danger:hover{
        background:var(--clay);
        color:#fff;
    }

    .tasks-page .mono{
        font-family:'JetBrains Mono', monospace;
    }
</style>

<div class="container-fluid tasks-page">

    <div class="page-header">
        <h1>Tâches / Rappels</h1>
        @can('tasks.create')
            <a href="{{ route('tasks.create') }}" class="btn-add">
                <i class="bi bi-plus-lg"></i> Nouvelle tâche
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('tasks.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Recherche</label>
                <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="Titre, référence, responsable...">
            </div>
            <div class="col-md-2">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    <option value="à faire" {{ $status == 'à faire' ? 'selected' : '' }}>À faire</option>
                    <option value="en cours" {{ $status == 'en cours' ? 'selected' : '' }}>En cours</option>
                    <option value="terminée" {{ $status == 'terminée' ? 'selected' : '' }}>Terminée</option>
                    <option value="annulée" {{ $status == 'annulée' ? 'selected' : '' }}>Annulée</option>
                </select>
            </div>
            <div class="col-md-2">
                <label>Priorité</label>
                <select name="priority" class="form-select">
                    <option value="">Toutes</option>
                    <option value="faible" {{ $priority == 'faible' ? 'selected' : '' }}>Faible</option>
                    <option value="normale" {{ $priority == 'normale' ? 'selected' : '' }}>Normale</option>
                    <option value="haute" {{ $priority == 'haute' ? 'selected' : '' }}>Haute</option>
                    <option value="urgente" {{ $priority == 'urgente' ? 'selected' : '' }}>Urgente</option>
                </select>
            </div>
            <div class="col-md-2">
                <label>Responsable</label>
                <select name="assigned_to" class="form-select">
                    <option value="">Tous</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $assignedTo == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('tasks.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Réf.</th>
                        <th>Titre</th>
                        <th>Responsable</th>
                        <th>Priorité</th>
                        <th>Échéance</th>
                        <th>Statut</th>
                        <th>Lié à</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $task)
                        <tr class="{{ $task->isOverdue() ? 'table-danger' : '' }}">
                            <td><span class="mono text-muted">{{ $task->reference }}</span></td>
                            <td><strong>{{ $task->title }}</strong></td>
                            <td>{{ $task->assignedUser?->name ?? '—' }}</td>
                            <td><span class="badge bg-{{ $task->priorityClass() }}">{{ ucfirst($task->priority) }}</span></td>
                            <td>
                                {{ $task->due_date->format('d/m/Y H:i') }}
                                @if($task->isOverdue())
                                    <span class="badge bg-danger">En retard</span>
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $task->statusClass() }}">{{ ucfirst($task->status) }}</span></td>
                            <td>
                                @if($task->taskable)
                                    @php
                                        $taskableLabel = match(class_basename($task->taskable_type)) {
                                            'Client' => 'Client',
                                            'Property' => 'Bien',
                                            'Transaction' => 'Transaction',
                                            'Appointment' => 'RDV',
                                            default => class_basename($task->taskable_type),
                                        };
                                    @endphp
                                    <span class="badge bg-info">{{ $taskableLabel }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-info" title="Voir"><i class="bi bi-eye"></i></a>
                                    @can('tasks.edit')
                                        <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-warning" title="Modifier"><i class="bi bi-pencil-square"></i></a>
                                    @endcan
                                    @can('tasks.delete')
                                        <form action="{{ route('tasks.destroy', $task) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer cette tâche ?')"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i> Aucune tâche trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end p-3">
            {{ $tasks->links() }}
        </div>
    </div>
</div>

@endsection
