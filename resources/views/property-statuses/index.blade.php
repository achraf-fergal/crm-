@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Statuts des biens')
@section('content')

<style>
    .property-statuses-page{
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
    .property-statuses-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .property-statuses-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .property-statuses-page .btn-add-new{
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
    .property-statuses-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .property-statuses-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .property-statuses-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .property-statuses-page .form-control,
    .property-statuses-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .property-statuses-page .form-control:focus,
    .property-statuses-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .property-statuses-page .btn-filter{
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
    .property-statuses-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .property-statuses-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .property-statuses-page table{
        margin:0;
    }
    .property-statuses-page thead{
        background:var(--porcelain);
    }
    .property-statuses-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .property-statuses-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .property-statuses-page tbody tr:hover{
        background:var(--porcelain);
    }
    .property-statuses-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .property-statuses-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .property-statuses-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .property-statuses-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .property-statuses-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .property-statuses-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .property-statuses-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
    .property-statuses-page .status-dot{
        width:12px;
        height:12px;
        border-radius:50%;
        display:inline-block;
        margin-right:8px;
    }
</style>

<div class="container-fluid property-statuses-page">

    <div class="toolbar">
        @can('property-statuses.create')
            <a href="{{ route('property-statuses.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau statut
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('property-statuses.index') }}" class="row g-3 align-items-end">
            <div class="col-md-10">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Rechercher un statut...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('property-statuses.index') }}" class="btn-filter flex-fill text-center">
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
                        <th>Nom</th>
                        <th>Code</th>
                        <th>Ordre</th>
                        <th>Défaut</th>
                        <th>Statut</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($propertyStatuses as $status)
                        <tr>
                            <td>{{ $status->id }}</td>
                            <td>
                                <span class="status-dot" style="background-color:{{ $status->color }}"></span>
                                <strong>{{ $status->name }}</strong>
                            </td>
                            <td><code>{{ $status->code }}</code></td>
                            <td>{{ $status->sort_order }}</td>
                            <td>
                                @if($status->is_default)
                                    <span class="badge bg-success">Par défaut</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($status->active)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('property-statuses.view')
                                        <a href="{{ route('property-statuses.show', $status) }}" class="btn btn-info btn-sm" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('property-statuses.edit')
                                        <a href="{{ route('property-statuses.edit', $status) }}" class="btn btn-warning btn-sm" title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('property-statuses.delete')
                                        <form action="{{ route('property-statuses.destroy', $status) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer" onclick="return confirm('Supprimer ce statut ?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucun statut de bien trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($propertyStatuses->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $propertyStatuses->firstItem() }}</strong> à <strong>{{ $propertyStatuses->lastItem() }}</strong> sur <strong>{{ $propertyStatuses->total() }}</strong> statuts
            </div>
            <div>
                {{ $propertyStatuses->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
