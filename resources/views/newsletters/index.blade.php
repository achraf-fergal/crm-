@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Newsletters')
@section('content')

<style>
    .newsletters-page{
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
    .newsletters-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .newsletters-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .newsletters-page .btn-add-new{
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
    .newsletters-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .newsletters-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .newsletters-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .newsletters-page .form-control,
    .newsletters-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .newsletters-page .form-control:focus,
    .newsletters-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .newsletters-page .btn-filter{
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
    .newsletters-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .newsletters-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .newsletters-page table{
        margin:0;
    }
    .newsletters-page thead{
        background:var(--porcelain);
    }
    .newsletters-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .newsletters-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .newsletters-page tbody tr:hover{
        background:var(--porcelain);
    }
    .newsletters-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .newsletters-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .newsletters-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .newsletters-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .newsletters-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .newsletters-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .newsletters-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid newsletters-page">

    <div class="toolbar">
        @can('newsletters.create')
            <a href="{{ route('newsletters.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle newsletter
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('newsletters.index') }}" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Nom ou objet...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('newsletters.index') }}" class="btn-filter flex-fill text-center">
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
                        <th>Nom</th>
                        <th>Objet</th>
                        <th>Statut</th>
                        <th>Destinataires</th>
                        <th>Envoyée le</th>
                        <th class="text-center" width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newsletters as $newsletter)
                        <tr>
                            <td>{{ $newsletter->name }}</td>
                            <td>{{ $newsletter->subject }}</td>
                            <td>
                                <span class="badge bg-{{ $newsletter->status_color }}">{{ $newsletter->status_label }}</span>
                            </td>
                            <td>
                                @if($newsletter->isSent())
                                    {{ $newsletter->sent_logs_count }} / {{ $newsletter->logs_count }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $newsletter->sent_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('newsletters.view')
                                        <a href="{{ route('newsletters.show', $newsletter) }}" class="btn btn-info btn-sm" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('newsletters.preview')
                                        <a href="{{ route('newsletters.preview', $newsletter) }}" class="btn btn-warning btn-sm" title="Prévisualiser">
                                            <i class="bi bi-eye-slash"></i>
                                        </a>
                                    @endcan
                                    @can('newsletters.edit')
                                        @if($newsletter->canBeEdited())
                                            <a href="{{ route('newsletters.edit', $newsletter) }}" class="btn btn-warning btn-sm" title="Modifier">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        @endif
                                    @endcan
                                    @can('newsletters.send')
                                        @if($newsletter->canBeSent())
                                            <form action="{{ route('newsletters.send', $newsletter) }}" method="POST" class="d-inline" onsubmit="return confirm('Envoyer cette newsletter maintenant ?')">
                                                @csrf
                                                <button type="submit" class="btn btn-info btn-sm" title="Envoyer">
                                                    <i class="bi bi-send"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($newsletter->canBeCancelled())
                                            <form action="{{ route('newsletters.cancel', $newsletter) }}" method="POST" class="d-inline" onsubmit="return confirm('Annuler cette newsletter programmée ?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-warning btn-sm" title="Annuler">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('newsletters.delete')
                                        @if($newsletter->canBeDeleted())
                                            <form action="{{ route('newsletters.destroy', $newsletter) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette newsletter ?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune newsletter trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($newsletters->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $newsletters->firstItem() }}</strong> à <strong>{{ $newsletters->lastItem() }}</strong> sur <strong>{{ $newsletters->total() }}</strong> newsletters
            </div>
            <div>
                {{ $newsletters->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
