@extends('layouts.admin-pro')

@section('page-eyebrow', 'Gestion des tâches')
@section('page-title', 'Détails de la tâche ' . $task->reference)

@section('content')

<style>

    .task-show-page{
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

    .task-show-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        text-decoration:none;
        padding:6px 2px;
        border-bottom:1px solid transparent;
    }

    .task-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .task-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .task-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .task-show-page label.fw-bold{
        color:var(--text-muted)!important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600!important;
    }

    .task-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .task-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
    }

    .task-show-page .badge.bg-primary{
        background:#0D6EFD!important;
    }

    .task-show-page .badge.bg-success{
        background:#2E4F3F!important;
    }

    .task-show-page .badge.bg-warning{
        background:#C9A227!important;
        color:#1F4739!important;
    }

    .task-show-page .badge.bg-danger{
        background:#8C3F2C!important;
    }

    .task-show-page .badge.bg-info{
        background:#4A6A8A!important;
    }

    .task-show-page .card-footer{
        background:#fff;
        border-top:1px solid var(--line);
        padding:18px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .task-show-page .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

    .task-show-page .btn-warning:hover{
        background:var(--gold-light);
    }

    .task-show-page .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

</style>

<div class="container-fluid task-show-page">

    <div class="mb-3">
        <a href="{{ route('tasks.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">
        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Référence</label>
                    <div class="form-control mono">{{ $task->reference }}</div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Statut</label>
                    <div class="form-control">
                        <span class="badge bg-{{ $task->statusClass() }}">{{ ucfirst($task->status) }}</span>
                    </div>
                </div>

                <div class="col-md-12 mb-4">
                    <label class="fw-bold">Titre</label>
                    <div class="form-control">{{ $task->title }}</div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Priorité</label>
                    <div class="form-control">
                        <span class="badge bg-{{ $task->priorityClass() }}">{{ ucfirst($task->priority) }}</span>
                    </div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Date limite</label>
                    <div class="form-control">
                        {{ $task->due_date->format('d/m/Y H:i') }}
                        @if($task->isOverdue())
                            <span class="badge bg-danger ms-2">En retard</span>
                        @endif
                    </div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Responsable</label>
                    <div class="form-control">{{ $task->assignedUser?->name ?? '—' }}</div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Créée par</label>
                    <div class="form-control">{{ $task->creator?->name ?? '—' }}</div>
                </div>

                @if($task->taskable)
                    <div class="col-md-6 mb-4">
                        <label class="fw-bold">Lié à</label>
                        <div class="form-control">
                            @php
                                $label = match(class_basename($task->taskable_type)) {
                                    'Client' => 'Client : ' . ($task->taskable->first_name ?? '') . ' ' . ($task->taskable->last_name ?? ''),
                                    'Property' => 'Bien : ' . ($task->taskable->reference ?? ''),
                                    'Transaction' => 'Transaction : ' . ($task->taskable->reference ?? ''),
                                    'Appointment' => 'Rendez-vous : ' . ($task->taskable->reference ?? ''),
                                    default => class_basename($task->taskable_type),
                                };
                                $routeName = match(class_basename($task->taskable_type)) {
                                    'Client' => 'clients.show',
                                    'Property' => 'properties.show',
                                    'Transaction' => 'transactions.show',
                                    'Appointment' => 'appointments.show',
                                    default => null,
                                };
                            @endphp
                            @if($routeName)
                                <a href="{{ route($routeName, $task->taskable) }}">{{ $label }}</a>
                            @else
                                {{ $label }}
                            @endif
                        </div>
                    </div>
                @endif

                <div class="col-md-12 mb-4">
                    <label class="fw-bold">Description</label>
                    <div class="form-control" style="min-height:120px;align-items:flex-start;padding-top:12px;">
                        {{ $task->description ?: 'Aucune description.' }}
                    </div>
                </div>

                @if($task->completed_at)
                    <div class="col-md-6 mb-4">
                        <label class="fw-bold">Terminée le</label>
                        <div class="form-control">
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> {{ $task->completed_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>
                @endif

                <div class="col-12">
                    <hr>
                    <h5 class="mb-4">Informations système</h5>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Date de création</label>
                    <div class="form-control">{{ $task->created_at->format('d/m/Y H:i') }}</div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Dernière modification</label>
                    <div class="form-control">{{ $task->updated_at->format('d/m/Y H:i') }}</div>
                </div>

            </div>

        </div>

        <div class="card-footer">
            @can('tasks.edit')
                <a href="{{ route('tasks.edit', $task) }}" class="btn btn-warning">
                    <i class="bi bi-pencil-square"></i> Modifier
                </a>
            @endcan
            @can('tasks.delete')
                <form action="{{ route('tasks.destroy', $task) }}" method="POST">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Supprimer cette tâche ?')">
                        <i class="bi bi-trash"></i> Supprimer
                    </button>
                </form>
            @endcan
        </div>

    </div>

</div>

@endsection
