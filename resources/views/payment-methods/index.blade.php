@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Modes de paiement')
@section('content')

<style>
    .payment-methods-page{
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
    .payment-methods-page .alert-success{
        background:#EAF3EC; border:1px solid #BFD9C6; color:var(--emerald); border-radius:10px;
    }
    .payment-methods-page .toolbar{
        display:flex; justify-content:flex-end; align-items:center;
        flex-wrap:wrap; gap:12px; margin-bottom:18px;
    }
    .payment-methods-page .btn-add-new{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem; text-decoration:none;
        display:inline-flex; align-items:center; gap:8px;
    }
    .payment-methods-page .btn-add-new:hover{ background:var(--gold-light); color:var(--emerald); }
    .payment-methods-page .filters-card{
        border:1px solid var(--line); border-radius:14px; background:var(--card);
        padding:18px 20px; margin-bottom:20px;
    }
    .payment-methods-page .filters-card label{
        font-size:.75rem; font-weight:600; text-transform:uppercase; letter-spacing:.03em;
        color:var(--text-muted); margin-bottom:4px;
    }
    .payment-methods-page .form-control,
    .payment-methods-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:9px 12px;
        font-size:.88rem; background:var(--porcelain); color:var(--text);
    }
    .payment-methods-page .form-control:focus,
    .payment-methods-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .payment-methods-page .btn-filter{
        border:1px solid var(--line); border-radius:10px; color:var(--text-muted);
        font-size:.85rem; padding:9px 16px; background:#fff; font-weight:600;
        text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:6px;
    }
    .payment-methods-page .btn-filter:hover{ border-color:var(--emerald); color:var(--emerald); }
    .payment-methods-page .table-card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden; background:var(--card);
    }
    .payment-methods-page table{ margin:0; }
    .payment-methods-page thead{ background:var(--porcelain); }
    .payment-methods-page thead th{
        color:var(--text-muted); font-size:.72rem; text-transform:uppercase; letter-spacing:.05em;
        font-weight:700; border-bottom:1px solid var(--line); padding:14px 16px; white-space:nowrap;
    }
    .payment-methods-page tbody td{
        padding:14px 16px; font-size:.88rem; color:var(--text);
        border-bottom:1px solid var(--line); vertical-align:middle;
    }
    .payment-methods-page tbody tr:hover{ background:var(--porcelain); }
    .payment-methods-page .badge{
        font-size:.72rem; font-weight:600; border-radius:999px; padding:5px 11px;
    }
    .payment-methods-page .btn-sm{
        border-radius:8px; border:none; font-size:.80rem; padding:6px 10px;
    }
    .payment-methods-page .btn-info{
        background:var(--porcelain); color:var(--emerald); border:1px solid var(--line);
    }
    .payment-methods-page .btn-warning{
        background:var(--gold); color:var(--emerald);
    }
    .payment-methods-page .btn-danger{
        background:var(--clay); color:#fff;
    }
    .payment-methods-page .page-link{
        color:var(--text); border-color:var(--line);
    }
    .payment-methods-page .page-item.active .page-link{
        background:var(--gold); border-color:var(--gold); color:var(--emerald);
    }
    .payment-methods-page .method-dot{
        width:12px; height:12px; border-radius:50%; display:inline-block; margin-right:8px;
    }
</style>

<div class="container-fluid payment-methods-page">

    <div class="toolbar">
        @can('payment-methods.create')
            <a href="{{ route('payment-methods.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau mode
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('payment-methods.index') }}" class="row g-3 align-items-end">
            <div class="col-md-10">
                <label>Recherche</label>
                <input type="text" name="search" class="form-control" placeholder="Rechercher un mode..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('payment-methods.index') }}" class="btn-filter flex-fill text-center">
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
                    @forelse($paymentMethods as $method)
                        <tr>
                            <td>{{ $method->id }}</td>
                            <td>
                                <span class="method-dot" style="background-color:{{ $method->color }}"></span>
                                <strong>{{ $method->name }}</strong>
                            </td>
                            <td>{{ Str::limit($method->description, 60) }}</td>
                            <td>{{ $method->sort_order }}</td>
                            <td>
                                @if($method->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('payment-methods.view')
                                        <a href="{{ route('payment-methods.show', $method) }}" class="btn btn-info btn-sm" title="Voir"><i class="bi bi-eye"></i></a>
                                    @endcan
                                    @can('payment-methods.edit')
                                        <a href="{{ route('payment-methods.edit', $method) }}" class="btn btn-warning btn-sm" title="Modifier"><i class="bi bi-pencil-square"></i></a>
                                    @endcan
                                    @can('payment-methods.delete')
                                        <form action="{{ route('payment-methods.destroy', $method) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Supprimer ce mode de paiement ?')" class="btn btn-danger btn-sm" title="Supprimer"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Aucun mode de paiement trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($paymentMethods->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de
                <strong>{{ $paymentMethods->firstItem() }}</strong>
                à
                <strong>{{ $paymentMethods->lastItem() }}</strong>
                sur
                <strong>{{ $paymentMethods->total() }}</strong>
                modes de paiement
            </div>
            <div>
                {{ $paymentMethods->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
