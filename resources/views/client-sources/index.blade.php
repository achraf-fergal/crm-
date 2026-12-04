@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Sources des prospects')
@section('content')

<style>
    .client-sources-page{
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

    .client-sources-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .client-sources-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .client-sources-page .btn-add-new{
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

    .client-sources-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .client-sources-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .client-sources-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .client-sources-page .form-control,
    .client-sources-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .client-sources-page .form-control:focus,
    .client-sources-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .client-sources-page .btn-filter{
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

    .client-sources-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .client-sources-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .client-sources-page table{
        margin:0;
    }

    .client-sources-page thead{
        background:var(--porcelain);
    }

    .client-sources-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .client-sources-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .client-sources-page tbody tr:hover{
        background:var(--porcelain);
    }

    .client-sources-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .client-sources-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .client-sources-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .client-sources-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .client-sources-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .client-sources-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .client-sources-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

    .client-sources-page .source-dot{
        width:12px;
        height:12px;
        border-radius:50%;
        display:inline-block;
        margin-right:8px;
    }
</style>

<div class="container-fluid client-sources-page">

    <div class="toolbar">
        @can('client-sources.create')
            <a href="{{ route('client-sources.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle source
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('client-sources.index') }}" class="row g-3 align-items-end">

            <div class="col-md-10">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Rechercher une source..."
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('client-sources.index') }}" class="btn-filter flex-fill text-center">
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
                        <th>Description</th>
                        <th>Ordre</th>
                        <th>Statut</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($clientSources as $source)
                        <tr>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ $source->id }}
                                </span>
                            </td>
                            <td>
                                <span class="source-dot" style="background-color:{{ $source->color }}"></span>
                                <strong>{{ $source->name }}</strong>
                            </td>
                            <td>
                                {{ Str::limit($source->description, 60) }}
                            </td>
                            <td>
                                {{ $source->sort_order }}
                            </td>
                            <td>
                                @if($source->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('client-sources.view')
                                        <a href="{{ route('client-sources.show', $source) }}"
                                           class="btn btn-info btn-sm"
                                           title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('client-sources.edit')
                                        <a href="{{ route('client-sources.edit', $source) }}"
                                           class="btn btn-warning btn-sm"
                                           title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('client-sources.delete')
                                        <form action="{{ route('client-sources.destroy', $source) }}"
                                              method="POST"
                                              class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Supprimer cette source ?')"
                                                    title="Supprimer">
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
                                Aucune source de prospect trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>

        </div>

    </div>

    @if($clientSources->hasPages())

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

            <div class="text-muted small">
                Affichage de
                <strong>{{ $clientSources->firstItem() }}</strong>
                à
                <strong>{{ $clientSources->lastItem() }}</strong>
                sur
                <strong>{{ $clientSources->total() }}</strong>
                sources
            </div>

            <div>
                {{ $clientSources->links() }}
            </div>

        </div>

    @endif

</div>

@endsection
