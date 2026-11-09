@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Catégories de documents')

@section('content')

<style>
    .document-categories-page{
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
    .document-categories-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .document-categories-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .document-categories-page .btn-add-new{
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
    .document-categories-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .document-categories-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .document-categories-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .document-categories-page .form-control,
    .document-categories-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .document-categories-page .form-control:focus,
    .document-categories-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .document-categories-page .btn-filter{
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
    .document-categories-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .document-categories-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .document-categories-page table{
        margin:0;
    }
    .document-categories-page thead{
        background:var(--porcelain);
    }
    .document-categories-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .document-categories-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .document-categories-page tbody tr:hover{
        background:var(--porcelain);
    }
    .document-categories-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .document-categories-page .badge.bg-success{ background:#2E4F3F !important; color:#fff !important; }
    .document-categories-page .badge.bg-danger{ background:#8C3F2C !important; color:#fff !important; }
    .document-categories-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .document-categories-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .document-categories-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .document-categories-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .document-categories-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .document-categories-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid document-categories-page">

    <div class="toolbar">
        @can('document-categories.create')
            <a href="{{ route('document-categories.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle catégorie
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('document-categories.index') }}" class="row g-3 align-items-end">
            <div class="col-md-10">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Rechercher une catégorie...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('document-categories.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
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
                        <th>Slug</th>
                        <th>Description</th>
                        <th>Ordre</th>
                        <th>Statut</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>{{ $category->id }}</td>
                            <td><strong>{{ $category->name }}</strong></td>
                            <td>{{ $category->slug }}</td>
                            <td>{{ Str::limit($category->description, 60) }}</td>
                            <td>{{ $category->sort_order }}</td>
                            <td>
                                @if($category->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('document-categories.view')
                                        <a href="{{ route('document-categories.show', $category) }}" class="btn btn-info btn-sm" title="Voir"><i class="bi bi-eye"></i></a>
                                    @endcan
                                    @can('document-categories.edit')
                                        <a href="{{ route('document-categories.edit', $category) }}" class="btn btn-warning btn-sm" title="Modifier"><i class="bi bi-pencil-square"></i></a>
                                    @endcan
                                    @can('document-categories.delete')
                                        <form action="{{ route('document-categories.destroy', $category) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" onclick="return confirm('Supprimer cette catégorie ?')" class="btn btn-danger btn-sm" title="Supprimer"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune catégorie trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($categories->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $categories->firstItem() }}</strong> à <strong>{{ $categories->lastItem() }}</strong> sur <strong>{{ $categories->total() }}</strong> catégories
            </div>
            <div>
                {{ $categories->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
