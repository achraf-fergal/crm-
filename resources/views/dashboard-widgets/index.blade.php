@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration')
@section('page-title', 'Widgets du tableau de bord')

@section('content')

<style>
    .dashboard-widgets-page{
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
    .dashboard-widgets-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .dashboard-widgets-page .btn-add-new{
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
    .dashboard-widgets-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .dashboard-widgets-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .dashboard-widgets-page table{
        margin:0;
    }
    .dashboard-widgets-page thead{
        background:var(--porcelain);
    }
    .dashboard-widgets-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .dashboard-widgets-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .dashboard-widgets-page tbody tr:hover{
        background:var(--porcelain);
    }
    .dashboard-widgets-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .dashboard-widgets-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .dashboard-widgets-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .dashboard-widgets-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .dashboard-widgets-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .dashboard-widgets-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .dashboard-widgets-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid dashboard-widgets-page">

    <div class="toolbar">
        @can('dashboard-widgets.create')
            <a href="{{ route('dashboard-widgets.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau widget
            </a>
        @endcan
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ordre</th>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Métrique</th>
                        <th>Rôles</th>
                        <th>Statut</th>
                        <th class="text-center" width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($widgets as $widget)
                        <tr>
                            <td>{{ $widget->sort_order }}</td>
                            <td class="fw-medium">{{ $widget->name }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ __("dashboard.widget.type.$widget->type") }}
                                </span>
                            </td>
                            <td>{{ __("dashboard.widget.metric.$widget->metric") }}</td>
                            <td>
                                @forelse($widget->roles as $role)
                                    <span class="badge bg-secondary">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted">Tous les rôles</span>
                                @endforelse
                            </td>
                            <td>
                                @if($widget->is_active)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-secondary">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('dashboard-widgets.edit')
                                        <form action="{{ route('dashboard-widgets.toggle', $widget) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-warning" title="{{ $widget->is_active ? 'Désactiver' : 'Activer' }}">
                                                <i class="bi bi-toggle-{{ $widget->is_active ? 'on' : 'off' }}"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('dashboard-widgets.edit', $widget) }}" class="btn btn-info btn-sm" title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('dashboard-widgets.delete')
                                        <form action="{{ route('dashboard-widgets.destroy', $widget) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce widget ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer">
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
                                Aucun widget configuré.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($widgets->hasPages())
            <div class="d-flex justify-content-between align-items-center p-3 flex-wrap gap-2">
                <div class="text-muted small">
                    Affichage de <strong>{{ $widgets->firstItem() }}</strong> à <strong>{{ $widgets->lastItem() }}</strong> sur <strong>{{ $widgets->total() }}</strong> widgets
                </div>
                <div>
                    {{ $widgets->links() }}
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
