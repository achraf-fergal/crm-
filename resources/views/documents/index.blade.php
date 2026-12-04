@extends('layouts.admin-pro')

@section('page-eyebrow', 'Gestion documentaire')
@section('page-title', 'Documents')

@section('content')

<style>
    .documents-page{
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
    .documents-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .documents-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .documents-page .btn-add-new{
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
    .documents-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .documents-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .documents-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .documents-page .form-control,
    .documents-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .documents-page .form-control:focus,
    .documents-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .documents-page .btn-filter{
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
    .documents-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .documents-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .documents-page table{
        margin:0;
    }
    .documents-page thead{
        background:var(--porcelain);
    }
    .documents-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .documents-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .documents-page tbody tr:hover{
        background:var(--porcelain);
    }
    .documents-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .documents-page .badge.bg-info{
        background:#E4EEE6 !important;
        color:var(--emerald) !important;
    }
    .documents-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .documents-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .documents-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .documents-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .documents-page .btn-download{
        background:#E4F0F8;
        color:#1F5F8B;
        border:none;
        border-radius:8px;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
    }
    .documents-page .btn-download:hover{
        background:#1F5F8B;
        color:#fff;
    }
    .documents-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .documents-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid documents-page">

    <div class="toolbar">
        @can('document-categories.create')
            <a href="{{ route('document-categories.create') }}" class="btn-add-new">
                <i class="bi bi-tags"></i>
                Nouvelle catégorie
            </a>
        @endcan
        @can('documents.create')
            <a href="{{ route('documents.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau document
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('documents.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Rechercher un document...">
            </div>
            <div class="col-md-5">
                <label>Catégorie</label>
                <select name="document_category_id" class="form-select">
                    <option value="">Toutes les catégories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('document_category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('documents.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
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
                        <th>Référence</th>
                        <th>Titre</th>
                        <th>Catégorie</th>
                        <th>Parent</th>
                        <th>Taille</th>
                        <th>Ajouté par</th>
                        <th>Date</th>
                        <th class="text-center" width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $document)
                        <tr>
                            <td><strong>{{ $document->reference }}</strong></td>
                            <td>{{ $document->title }}</td>
                            <td>
                                @if($document->category)
                                    <span class="badge bg-info">{{ $document->category->name }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $parentLabel = match($document->documentable_type) {
                                        'App\\Models\\Client' => 'Client',
                                        'App\\Models\\Property' => 'Bien',
                                        'App\\Models\\Transaction' => 'Transaction',
                                        'App\\Models\\Appointment' => 'RDV',
                                        default => 'Élément',
                                    };
                                @endphp
                                <span class="badge bg-secondary">{{ $parentLabel }}</span>
                                <small class="text-muted">#{{ $document->documentable_id }}</small>
                            </td>
                            <td>{{ $document->humanReadableSize() }}</td>
                            <td>{{ $document->uploader?->name ?? '—' }}</td>
                            <td>{{ $document->created_at->format('d/m/Y') }}</td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('documents.view')
                                        <a href="{{ route('documents.show', $document) }}" class="btn btn-info btn-sm" title="Voir"><i class="bi bi-eye"></i></a>
                                    @endcan
                                    @can('documents.edit')
                                        <a href="{{ route('documents.edit', $document) }}" class="btn btn-warning btn-sm" title="Modifier"><i class="bi bi-pencil-square"></i></a>
                                    @endcan
                                    @can('documents.view')
                                        <a href="{{ route('documents.download', $document) }}" class="btn btn-download btn-sm" title="Télécharger"><i class="bi bi-download"></i></a>
                                    @endcan
                                    @can('documents.delete')
                                        <form action="{{ route('documents.destroy', $document) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" onclick="return confirm('Supprimer ce document ?')" class="btn btn-danger btn-sm" title="Supprimer"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucun document trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($documents->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $documents->firstItem() }}</strong> à <strong>{{ $documents->lastItem() }}</strong> sur <strong>{{ $documents->total() }}</strong> documents
            </div>
            <div>
                {{ $documents->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
