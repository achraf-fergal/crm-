@extends('layouts.admin-pro')
@section('page-eyebrow', 'Clients')
@section('page-title', 'Clients / Prospects')
@section('content')

<style>

    .clients-index-page{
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

    .clients-index-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .clients-index-page .toolbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .clients-index-page .btn-add-new{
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

    .clients-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .clients-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .clients-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .clients-index-page .form-control,
    .clients-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .clients-index-page .form-control:focus,
    .clients-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .clients-index-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
    }

    .clients-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .clients-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .clients-index-page table{
        margin:0;
    }

    .clients-index-page thead{
        background:var(--porcelain);
    }

    .clients-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .clients-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .clients-index-page tbody tr:last-child td{
        border-bottom:none;
    }

    .clients-index-page tbody tr:hover{
        background:var(--porcelain);
    }

    .clients-index-page .text-success{
        color:var(--emerald) !important;
    }

    .clients-index-page .badge{
        font-weight:600;
        font-size:.72rem;
        padding:5px 11px;
        border-radius:999px;
    }

    .clients-index-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .clients-index-page .badge.bg-warning{
        background:var(--gold) !important;
        color:var(--emerald) !important;
    }

    .clients-index-page .badge.bg-secondary{
        background:var(--porcelain) !important;
        color:var(--text-muted) !important;
        border:1px solid var(--line);
    }

    .clients-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.8rem;
        padding:6px 10px;
    }

    .clients-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .clients-index-page .btn-info:hover{
        background:#fff;
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .clients-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .clients-index-page .btn-warning:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .clients-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .clients-index-page .btn-danger:hover{
        background:#8C3F2C;
        color:#fff;
    }

    .clients-index-page .pagination{
        padding:16px;
        margin:0;
    }

    .clients-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .clients-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid clients-index-page">

    <div class="toolbar">

        <div></div>

        <div class="d-flex gap-2">

            @can('clients.view')

            <div class="dropdown">
                <button class="btn-filter dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download"></i> Exporter
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="{{ route('clients.export', 'csv') }}">CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('clients.export', 'xlsx') }}">Excel</a></li>
                </ul>
            </div>

            @endcan

            @can('clients.create')

            <div class="dropdown">
                <button class="btn-filter dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-upload"></i> Importer
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="{{ route('clients.import.template') }}">
                            Modèle CSV
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('clients.import') }}" method="POST" enctype="multipart/form-data" class="px-3 py-2">
                            @csrf
                            <input type="file" name="file" accept=".csv,.xlsx,.xls" class="form-control form-control-sm mb-2" required>
                            <button type="submit" class="btn btn-add btn-sm w-100">Importer</button>
                        </form>
                    </li>
                </ul>
            </div>

            <a href="{{ route('clients.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau prospect
            </a>

            @endcan

        </div>

    </div>

    <div class="filters-card">

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-3">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Nom ou téléphone"
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-2">
                <label>Statut</label>
                <select name="status" class="form-select">

                    <option value="">Tous les statuts</option>

                    <option value="prospect"
                        @selected(request('status')=='prospect')>
                        Prospect
                    </option>

                    <option value="client"
                        @selected(request('status')=='client')>
                        Client
                    </option>

                </select>
            </div>

            <div class="col-md-2">
                <label>Activité</label>
                <select name="is_active" class="form-select">

                    <option value="">Tous</option>

                    <option value="1"
                        @selected(request('is_active')=='1')>
                        Actif
                    </option>

                    <option value="0"
                        @selected(request('is_active')=='0')>
                        Inactif
                    </option>

                </select>
            </div>

            <div class="col-md-2">
                <label>Type de bien</label>
                <select name="property_type_id" class="form-select">

                    <option value="">Tous les types</option>

                    @foreach($propertyTypes as $type)

                        <option
                            value="{{ $type->id }}"
                            @selected(request('property_type_id')==$type->id)>
                            {{ $type->name }}
                        </option>

                    @endforeach

                </select>
            </div>

            <div class="col-md-2">
                <label>Campagne</label>
                <select name="campaign_id" class="form-select">

                    <option value="">Toutes</option>

                    @foreach($campaigns as $campaign)

                        <option
                            value="{{ $campaign->id }}"
                            @selected(request('campaign_id')==$campaign->id)>
                            {{ $campaign->name }}
                        </option>

                    @endforeach

                </select>
            </div>

            <div class="col-md-2">
                <label>Ville</label>
                <input
                    type="text"
                    name="city"
                    class="form-control"
                    placeholder="Ville"
                    value="{{ request('city') }}">
            </div>

            <div class="col-md-2">
                <label>Tri</label>
                <select name="sort" class="form-select">

                    <option value="">Tri</option>
                    <option value="budget_asc" @selected(request('sort')=='budget_asc')>Budget ↑</option>
                    <option value="budget_desc" @selected(request('sort')=='budget_desc')>Budget ↓</option>
                    <option value="name" @selected(request('sort')=='name')>Nom</option>
                    <option value="status" @selected(request('sort')=='status')>Statut</option>

                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('clients.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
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
                    <th>Nom complet</th>
                    <th>Téléphone</th>
                    <th>Email</th>
                    <th>Budget</th>
                    <th>Type recherché</th>
                    <th>Campagne</th>
                    <th>Statut</th>
                    <th>Biens & Transactions</th>
                    <th>Activité</th>
                    <th width="140" class="text-center">Actions</th>
                </tr>

                </thead>

                <tbody>

                @forelse($clients as $client)

                    <tr>

                        <td>
                            <a href="{{ route('clients.show', $client) }}" class="text-decoration-none">
                                <span class="badge bg-secondary font-monospace">
                                    {{ $client->reference }}
                                </span>
                            </a>
                        </td>

                        <td>
                            <a href="{{ route('clients.show', $client) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                {{ $client->full_name }}
                            </a>
                        </td>

                        <td>{{ $client->phone }}</td>

                        <td>{{ $client->email ?? '-' }}</td>

                        <td>
                            <span class="fw-semibold text-success">
                                {{ number_format($client->budget,2,',',' ') }} DH
                            </span>
                        </td>

                        <td>{{ $client->propertyType->name ?? '-' }}</td>

                        <td>{{ $client->campaign->name ?? '-' }}</td>

                        <td>

                            @if($client->status=='prospect')
                                <span class="badge bg-warning">Prospect</span>
                            @else
                                <span class="badge bg-success">Client</span>
                            @endif

                        </td>

                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                @if(($client->purchases_count ?? 0) > 0)
                                    <span class="badge bg-success" title="{{ $client->purchases_count }} bien(s) acheté(s)">
                                        <i class="bi bi-bag-check me-1"></i>{{ $client->purchases_count }}
                                    </span>
                                @endif
                                @if(($client->reservations_count ?? 0) > 0)
                                    <span class="badge bg-warning text-dark" title="{{ $client->reservations_count }} bien(s) réservé(s)">
                                        <i class="bi bi-bookmark-star me-1"></i>{{ $client->reservations_count }}
                                    </span>
                                @endif
                                @if(($client->opportunities_count ?? 0) > 0)
                                    <span class="badge bg-primary" title="{{ $client->opportunities_count }} opportunité(s) en cours">
                                        <i class="bi bi-graph-up me-1"></i>{{ $client->opportunities_count }}
                                    </span>
                                @endif
                                @if(($client->purchases_count ?? 0) == 0 && ($client->reservations_count ?? 0) == 0 && ($client->opportunities_count ?? 0) == 0)
                                    <span class="text-muted small">—</span>
                                @endif
                            </div>
                        </td>

                        <td>

                            @if($client->is_active)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-secondary">Inactif</span>
                            @endif

                        </td>

                        <td class="text-center">

                            <div class="d-inline-flex gap-1">

                                @can('clients.view')

                                <a href="{{ route('clients.show',$client) }}"
                                   class="btn btn-info btn-sm">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @endcan

                                @can('clients.edit')

                                <a href="{{ route('clients.edit',$client) }}"
                                   class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                @endcan

                                @can('clients.delete')

                                <form action="{{ route('clients.destroy',$client) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        onclick="return confirm('Supprimer ce client ?')"
                                        class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </form>

                                @endcan

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="10" class="text-center py-5">
                            Aucun client/prospect trouvé.
                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

        @if($clients->hasPages())

            {{ $clients->links() }}

        @endif

    </div>

</div>

@endsection