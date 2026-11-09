@extends('layouts.admin-pro')

@section('page-eyebrow', 'Transactions')
@section('page-title', 'Suivi commercial / Transactions')

@section('content')

<style>

    .transactions-index-page{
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

    .transactions-index-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .transactions-index-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .transactions-index-page .btn-add-new{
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

    .transactions-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .transactions-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .transactions-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .transactions-index-page .form-control,
    .transactions-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .transactions-index-page .form-control:focus,
    .transactions-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .transactions-index-page .btn-filter{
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

    .transactions-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .transactions-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .transactions-index-page table{
        margin:0;
    }

    .transactions-index-page thead{
        background:var(--porcelain);
    }

    .transactions-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .transactions-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .transactions-index-page tbody tr:hover{
        background:var(--porcelain);
    }

    .transactions-index-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .transactions-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .transactions-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .transactions-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .transactions-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .transactions-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .transactions-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid transactions-index-page">


<div class="toolbar">

    @can('transactions.create')

    <a href="{{ route('transactions.create') }}"
       class="btn-add-new">

        <i class="bi bi-plus-circle"></i>
        Nouvelle transaction

    </a>

    @endcan

</div>


<div class="filters-card">

<form method="GET"
      class="row g-3 align-items-end">

    <div class="col-md-3">
        <label>Recherche</label>
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Référence, client ou bien"
            value="{{ request('search') }}">
    </div>

    <div class="col-md-3">
        <label>Statut</label>
        <select name="status" class="form-select">
            <option value="">Tous</option>
            <option value="prospect" @selected(request('status')=='prospect')>Prospect</option>
            <option value="negociation" @selected(request('status')=='negociation')>Négociation</option>
            <option value="reservation" @selected(request('status')=='reservation')>Réservation</option>
            <option value="contrat_signe" @selected(request('status')=='contrat_signe')>Contrat signé</option>
            <option value="paiement" @selected(request('status')=='paiement')>Paiement</option>
            <option value="vendu" @selected(request('status')=='vendu')>Vendu</option>
            <option value="annule" @selected(request('status')=='annule')>Annulé</option>
        </select>
    </div>

    @if($commercials->isNotEmpty())
    <div class="col-md-3">
        <label>Commercial</label>
        <select name="commercial_id" class="form-select">
            <option value="">Tous</option>
            @foreach($commercials as $commercial)
                <option value="{{ $commercial->id }}" @selected((string) request('commercial_id') === (string) $commercial->id)>
                    {{ $commercial->name }}
                </option>
            @endforeach
        </select>
    </div>
    @endif

    <div class="col-md-2">
        <label>Date début</label>
        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
    </div>

    <div class="col-md-2">
        <label>Date fin</label>
        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
    </div>

    <div class="col-md-{{ $commercials->isNotEmpty() ? '4' : '4' }} d-flex gap-2">
        <button type="submit" class="btn-filter flex-fill">
            <i class="bi bi-funnel"></i>
        </button>
        <a href="{{ route('transactions.index') }}" class="btn-filter flex-fill text-center">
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
    <th>Client</th>
    <th>Bien</th>
    <th>Agent</th>
    <th>Prix de vente</th>
    <th>Statut</th>
    <th class="text-center" width="150">Actions</th>

</tr>

</thead>

<tbody>
@forelse($transactions as $transaction)

<tr>

    <td>

        <span class="badge bg-secondary">

            {{ $transaction->reference }}

        </span>

    </td>

    <td>

        <strong>

            {{ $transaction->client->full_name ?? '-' }}

        </strong>

        <div class="small text-muted">
            {{ $transaction->client->status ?? '-' }}
        </div>

    </td>

    <td>

        {{ $transaction->property->reference ?? '-' }}

    </td>

    <td>

        {{ $transaction->user->name ?? '-' }}

    </td>

    <td>

        {{ number_format($transaction->sale_price, 2, ',', ' ') }} €

    </td>

    <td>

        @switch($transaction->status)

            @case('prospect')
                <span class="badge bg-secondary">Prospect</span>
                @break

            @case('negociation')
                <span class="badge bg-info text-dark">Négociation</span>
                @break

            @case('reservation')
                <span class="badge bg-warning text-dark">Réservation</span>
                @break

            @case('contrat_signe')
                <span class="badge bg-primary">Contrat signé</span>
                @break

            @case('paiement')
                <span class="badge bg-info">Paiement</span>
                @break

            @case('vendu')
                <span class="badge bg-success">Vendu</span>
                @break

            @case('annule')
                <span class="badge bg-danger">Annulé</span>
                @break

        @endswitch

    </td>

    <td class="text-center">

        <div class="d-inline-flex gap-1">

            @can('transactions.view')

            <a href="{{ route('transactions.show',$transaction) }}"
               class="btn btn-info btn-sm"
               title="Voir">

                <i class="bi bi-eye"></i>

            </a>

            @endcan

            @can('transactions.edit')

            <a href="{{ route('transactions.edit',$transaction) }}"
               class="btn btn-warning btn-sm"
               title="Modifier">

                <i class="bi bi-pencil-square"></i>

            </a>

            @endcan

            @can('transactions.delete')

            <form action="{{ route('transactions.destroy',$transaction) }}"
                  method="POST"
                  class="d-inline">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Supprimer cette transaction ?')"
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

    <td colspan="7" class="text-center py-5">

        <i class="bi bi-receipt fs-2 d-block mb-2"></i>

        Aucune transaction trouvée.

    </td>

</tr>
@endforelse

</tbody>

</table>

</div>

</div>

@if($transactions->hasPages())

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

    <div class="text-muted small">

        Affichage de

        <strong>{{ $transactions->firstItem() }}</strong>

        à

        <strong>{{ $transactions->lastItem() }}</strong>

        sur

        <strong>{{ $transactions->total() }}</strong>

        transactions

    </div>

    <div>

        {{ $transactions->links() }}

    </div>

</div>

@endif

</div>

@endsection
