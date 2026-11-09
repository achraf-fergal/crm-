@extends('layouts.admin-pro')
@section('page-eyebrow', 'Immobilier')
@section('page-title', 'Gestion des tranches')
@section('content')

<style>
    .phases-index-page{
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
    .phases-index-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .phases-index-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .phases-index-page .btn-add-new{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }
    .phases-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .phases-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .phases-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .phases-index-page .form-control,
    .phases-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .phases-index-page .form-control:focus,
    .phases-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .phases-index-page .btn-filter{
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
    .phases-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .phases-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .phases-index-page table{
        margin:0;
    }
    .phases-index-page thead{
        background:var(--porcelain);
    }
    .phases-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .phases-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .phases-index-page tbody tr:hover{
        background:var(--porcelain);
    }
    .phases-index-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .phases-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .phases-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .phases-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .phases-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .phases-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .phases-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid phases-index-page">

    <div class="toolbar">
        @can('phases.create')
            <a href="{{ route('phases.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle tranche
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('phases.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Référence, tranche ou projet...">
            </div>
            <div class="col-md-3">
                <label>Projet</label>
                <select name="project_id" class="form-select">
                    <option value="">Tous les projets</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) $projectId === (string) $project->id)>
                            {{ $project->label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    <option value="1" @selected((string) $status === '1')>Actif</option>
                    <option value="0" @selected((string) $status === '0')>Inactif</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('phases.index') }}" class="btn-filter flex-fill text-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Projet</th>
                        <th>Référence</th>
                        <th>Tranche</th>
                        <th>Statut</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($phases as $phase)
                        <tr>
                            <td>{{ $phase->id }}</td>
                            <td>
                                <span class="fw-semibold text-primary">
                                    {{ $phase->project->label }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ $phase->reference }}
                                </span>
                            </td>
                            <td>{{ $phase->name }}</td>
                            <td>
                                @if($phase->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('phases.view')
                                        <a href="{{ route('phases.show', $phase) }}" class="btn btn-info btn-sm" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('phases.edit')
                                        <a href="{{ route('phases.edit', $phase) }}" class="btn btn-warning btn-sm" title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('phases.delete')
                                        <form action="{{ route('phases.destroy', $phase) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer" onclick="return confirm('Supprimer cette tranche ?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune tranche trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($phases->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $phases->firstItem() }}</strong> à <strong>{{ $phases->lastItem() }}</strong> sur <strong>{{ $phases->total() }}</strong> tranches
            </div>
            <div>
                {{ $phases->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
