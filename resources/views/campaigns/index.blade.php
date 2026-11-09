@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Campagnes marketing')
@section('content')

<style>
    .campaigns-page{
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
    .campaigns-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .campaigns-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .campaigns-page .btn-add-new{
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
    .campaigns-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .campaigns-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .campaigns-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .campaigns-page .form-control,
    .campaigns-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .campaigns-page .form-control:focus,
    .campaigns-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .campaigns-page .btn-filter{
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
    .campaigns-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .campaigns-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .campaigns-page table{
        margin:0;
    }
    .campaigns-page thead{
        background:var(--porcelain);
    }
    .campaigns-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .campaigns-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .campaigns-page tbody tr:hover{
        background:var(--porcelain);
    }
    .campaigns-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .campaigns-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .campaigns-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .campaigns-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .campaigns-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .campaigns-page .btn-toggle{
        background:#E0F2FE;
        color:#0369A1;
        border:none;
        border-radius:8px;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
    }
    .campaigns-page .btn-toggle:hover{
        background:#0369A1;
        color:#fff;
    }
    .campaigns-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .campaigns-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
    .campaigns-page .budget-cell{
        font-family:'JetBrains Mono',monospace;
        font-weight:600;
    }
    .campaigns-page .mono{
        font-family:'JetBrains Mono',monospace;
    }
</style>

<div class="container-fluid campaigns-page">

    <div class="toolbar">
        @can('campaigns.create')
            <a href="{{ route('campaigns.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle campagne
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('campaigns.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Nom ou référence...">
            </div>
            <div class="col-md-2">
                <label>Type</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    @foreach(\App\Models\Campaign::$types as $key => $label)
                        <option value="{{ $key }}" @selected(request('type') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Canal</label>
                <select name="channel" class="form-select">
                    <option value="">Tous</option>
                    @foreach(\App\Models\Campaign::$channels as $key => $label)
                        <option value="{{ $key }}" @selected(request('channel') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    @foreach(\App\Models\Campaign::$statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('campaigns.index') }}" class="btn-filter flex-fill text-center">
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
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Canal</th>
                        <th>Budget</th>
                        <th>Période</th>
                        <th>Statut</th>
                        <th>Prospects</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $campaign)
                        <tr>
                            <td><span class="mono">{{ $campaign->reference }}</span></td>
                            <td>{{ $campaign->name }}</td>
                            <td>{{ $campaign->type_label }}</td>
                            <td>{{ $campaign->channel_label }}</td>
                            <td class="budget-cell">{{ number_format($campaign->budget, 2, ',', ' ') }} MAD</td>
                            <td>
                                @if($campaign->start_date && $campaign->end_date)
                                    {{ $campaign->start_date->format('d/m/Y') }} - {{ $campaign->end_date->format('d/m/Y') }}
                                @elseif($campaign->start_date)
                                    À partir du {{ $campaign->start_date->format('d/m/Y') }}
                                @elseif($campaign->end_date)
                                    Jusqu'au {{ $campaign->end_date->format('d/m/Y') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $campaign->status_color }}">{{ $campaign->status_label }}</span>
                            </td>
                            <td>{{ $campaign->clients_count }}</td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('campaigns.view')
                                        <a href="{{ route('campaigns.show', $campaign) }}" class="btn btn-info btn-sm" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('campaigns.edit')
                                        <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-warning btn-sm" title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('campaigns.toggle')
                                        <form action="{{ route('campaigns.toggle-status', $campaign) }}" method="POST" class="d-inline" onsubmit="return confirm('Changer le statut de cette campagne ?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-toggle" title="Activer / Désactiver">
                                                <i class="bi bi-power"></i>
                                            </button>
                                        </form>
                                    @endcan
                                    @can('campaigns.delete')
                                        <form action="{{ route('campaigns.destroy', $campaign) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette campagne ?')">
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
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune campagne trouvée.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($campaigns->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $campaigns->firstItem() }}</strong> à <strong>{{ $campaigns->lastItem() }}</strong> sur <strong>{{ $campaigns->total() }}</strong> campagnes
            </div>
            <div>
                {{ $campaigns->links() }}
            </div>
        </div>
    @endif

</div>

@endsection
