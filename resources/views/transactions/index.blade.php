@extends('layouts.admin-pro')

@section('page-eyebrow', 'Transactions')
@section('page-title', 'Suivi commercial / Transactions')

@section('content')

<style>
    .transactions-index-page {
        --emerald: #1F4739;
        --emerald-dark: #153429;
        --emerald-light: #E8F0EC;
        --porcelain: #F8F9F8;
        --card: #FFFFFF;
        --gold: #C9A227;
        --gold-light: #FBF5E6;
        --clay: #B5533C;
        --text: #1C2420;
        --text-muted: #66726B;
        --line: #E5E9E6;
    }

    .transactions-index-page .toolbar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }

    .transactions-index-page .btn-add-new {
        background: var(--gold);
        border: none;
        color: var(--emerald-dark);
        font-weight: 700;
        border-radius: 8px;
        padding: 9px 20px;
        font-size: .88rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background .2s;
    }
    .transactions-index-page .btn-add-new:hover {
        background: #d8b233;
        color: var(--emerald-dark);
    }

    /* Stats strip */
    .stats-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }
    .stats-item {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .stats-item .stats-label {
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--text-muted);
        margin-bottom: 2px;
    }
    .stats-item .stats-val {
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--text);
        line-height: 1;
    }

    /* Filters */
    .transactions-index-page .filters-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        padding: 18px 20px;
        margin-bottom: 20px;
    }
    .transactions-index-page .filters-card label {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    .transactions-index-page .form-control,
    .transactions-index-page .form-select {
        border: 1px solid var(--line);
        border-radius: 8px;
        padding: 8px 12px;
        font-size: .86rem;
        background: var(--porcelain);
        color: var(--text);
    }
    .transactions-index-page .form-control:focus,
    .transactions-index-page .form-select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(201,162,39,.12);
        background: #fff;
    }
    .transactions-index-page .btn-filter {
        border: 1px solid var(--line);
        border-radius: 8px;
        color: var(--text);
        font-size: .85rem;
        padding: 8px 14px;
        background: #fff;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all .2s;
    }
    .transactions-index-page .btn-filter:hover {
        border-color: var(--emerald);
        color: var(--emerald);
        background: var(--emerald-light);
    }

    /* Table */
    .transactions-index-page .table-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        border-left: 3px solid var(--gold);
        overflow: hidden;
        background: var(--card);
    }
    .transactions-index-page thead th {
        color: var(--text-muted);
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        font-weight: 700;
        border-bottom: 1px solid var(--line);
        padding: 12px 14px;
        white-space: nowrap;
        background: var(--porcelain);
    }
    .transactions-index-page tbody td {
        padding: 12px 14px;
        font-size: .86rem;
        color: var(--text);
        border-bottom: 1px solid var(--line);
        vertical-align: middle;
    }
    .transactions-index-page tbody tr:hover {
        background: #FAFBF9;
    }

    /* Badges */
    .tx-badge {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        display: inline-block;
        white-space: nowrap;
    }
    .tx-badge-prospect { background: #F3F4F6; color: #4B5563; }
    .tx-badge-negociation { background: #E0E7FF; color: #3730A3; }
    .tx-badge-reservation { background: #FEF3C7; color: #92400E; }
    .tx-badge-contrat_signe { background: #DBEAFE; color: #1E40AF; }
    .tx-badge-paiement { background: #E0F2FE; color: #0369A1; }
    .tx-badge-vendu { background: #D1FAE5; color: #065F46; }
    .tx-badge-annule { background: #FEE2E2; color: #991B1B; }

    .action-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px solid var(--line);
        color: var(--text-muted);
        background: #fff;
        text-decoration: none;
        transition: all .2s;
    }
    .action-btn:hover {
        border-color: var(--emerald);
        color: var(--emerald);
        background: var(--emerald-light);
    }
    .action-btn.delete:hover {
        border-color: var(--clay);
        color: var(--clay);
        background: #FCECE9;
    }
</style>

<div class="container-fluid transactions-index-page px-0">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="toolbar">
        @can('transactions.create')
            <a href="{{ route('transactions.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouvelle transaction
            </a>
        @endcan
    </div>

    {{-- Résumé synthétique discret --}}
    <div class="stats-strip">
        <div class="stats-item">
            <div>
                <div class="stats-label">Total Transactions</div>
                <div class="stats-val">{{ $stats['total'] }}</div>
            </div>
            <i class="bi bi-receipt fs-3 text-muted"></i>
        </div>
        <div class="stats-item">
            <div>
                <div class="stats-label">Réservations en cours</div>
                <div class="stats-val" style="color:#D97706;">{{ $stats['reservations'] }}</div>
            </div>
            <i class="bi bi-bookmark-star fs-3 text-warning"></i>
        </div>
        <div class="stats-item">
            <div>
                <div class="stats-label">Actes Vente (Vendus)</div>
                <div class="stats-val text-success">{{ $stats['vendus'] }}</div>
            </div>
            <i class="bi bi-bag-check fs-3 text-success"></i>
        </div>
        <div class="stats-item">
            <div>
                <div class="stats-label">Annulations</div>
                <div class="stats-val text-danger">{{ $stats['annules'] }}</div>
            </div>
            <i class="bi bi-x-circle fs-3 text-danger"></i>
        </div>
    </div>

    {{-- Filtres de recherche --}}
    <div class="filters-card">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Réf transaction, client, bien, projet..."
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-2">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous les statuts</option>
                    <option value="prospect" @selected(request('status') === 'prospect')>Prospect</option>
                    <option value="negociation" @selected(request('status') === 'negociation')>Négociation</option>
                    <option value="reservation" @selected(request('status') === 'reservation')>Réservation</option>
                    <option value="contrat_signe" @selected(request('status') === 'contrat_signe')>Contrat signé</option>
                    <option value="paiement" @selected(request('status') === 'paiement')>Paiement</option>
                    <option value="vendu" @selected(request('status') === 'vendu')>Vendu</option>
                    <option value="annule" @selected(request('status') === 'annule')>Annulé</option>
                </select>
            </div>

            @if(isset($projects) && $projects->isNotEmpty())
            <div class="col-md-2">
                <label>Projet</label>
                <select name="project_id" class="form-select">
                    <option value="">Tous les projets</option>
                    @foreach($projects as $prj)
                        <option value="{{ $prj->id }}" @selected((string) request('project_id') === (string) $prj->id)>
                            {{ $prj->label }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

            @if($commercials->isNotEmpty())
            <div class="col-md-2">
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

            <div class="col-md-3 d-flex gap-2">
                <div class="flex-fill">
                    <label>Date début</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="flex-fill">
                    <label>Date fin</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
            </div>

            <div class="col-auto d-flex gap-2 ms-auto mt-2 mt-md-0">
                <button type="submit" class="btn-filter" title="Filtrer">
                    <i class="bi bi-funnel"></i> Filtrer
                </button>
                <a href="{{ route('transactions.index') }}" class="btn-filter" title="Réinitialiser">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Tableau des transactions --}}
    <div class="table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Référence</th>
                        <th>Client</th>
                        <th>Bien immobilier</th>
                        <th>Projet / Phase</th>
                        <th>Commercial</th>
                        <th>Prix de vente</th>
                        <th>Acompte</th>
                        <th>Statut</th>
                        <th>Date création</th>
                        <th class="text-end pe-3" width="130">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        @php
                            $prop = $transaction->property;
                            $client = $transaction->client;
                            $statusMap = [
                                'prospect' => ['label' => 'Prospect', 'class' => 'tx-badge-prospect'],
                                'negociation' => ['label' => 'Négociation', 'class' => 'tx-badge-negociation'],
                                'reservation' => ['label' => 'Réservation', 'class' => 'tx-badge-reservation'],
                                'contrat_signe' => ['label' => 'Contrat signé', 'class' => 'tx-badge-contrat_signe'],
                                'paiement' => ['label' => 'Paiement', 'class' => 'tx-badge-paiement'],
                                'vendu' => ['label' => 'Vendu', 'class' => 'tx-badge-vendu'],
                                'annule' => ['label' => 'Annulé', 'class' => 'tx-badge-annule'],
                            ];
                            $st = $statusMap[$transaction->status] ?? ['label' => ucfirst($transaction->status), 'class' => 'tx-badge-prospect'];
                        @endphp
                        <tr>
                            {{-- Référence --}}
                            <td class="ps-3">
                                @can('transactions.view', $transaction)
                                    <a href="{{ route('transactions.show', $transaction) }}" class="fw-bold font-monospace text-decoration-none" style="color:var(--emerald);">
                                        {{ $transaction->reference }}
                                    </a>
                                @else
                                    <span class="font-monospace fw-semibold">{{ $transaction->reference }}</span>
                                @endcan
                            </td>

                            {{-- Client --}}
                            <td>
                                @if($client)
                                    @can('view', $client)
                                        <a href="{{ route('clients.show', $client) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                            {{ $client->full_name }}
                                        </a>
                                    @else
                                        <span class="fw-semibold">{{ $client->full_name }}</span>
                                    @endcan
                                    <div class="small text-muted">
                                        {{ $client->status === 'prospect' ? 'Prospect' : 'Client' }}
                                    </div>
                                @else
                                    <span class="text-muted fst-italic">Client indisponible</span>
                                @endif
                            </td>

                            {{-- Bien immobilier --}}
                            <td>
                                @if($prop)
                                    @can('view', $prop)
                                        <a href="{{ route('properties.show', $prop) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                            {{ $prop->reference }}
                                        </a>
                                    @else
                                        <span class="fw-semibold">{{ $prop->reference }}</span>
                                    @endcan
                                    @if($prop->title && $prop->title !== $prop->reference)
                                        <div class="small text-muted text-truncate" style="max-width:180px;">{{ $prop->title }}</div>
                                    @endif
                                @else
                                    <span class="text-muted fst-italic">Bien indisponible</span>
                                @endif
                            </td>

                            {{-- Projet / Phase --}}
                            <td>
                                @if($prop && $prop->phase)
                                    <div class="fw-semibold">{{ $prop->phase->project?->label ?? '—' }}</div>
                                    <div class="small text-muted">{{ $prop->phase->name }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Commercial responsable --}}
                            <td>
                                <span class="small">{{ $transaction->user->name ?? '—' }}</span>
                            </td>

                            {{-- Prix de vente --}}
                            <td>
                                <strong class="text-dark">{{ number_format($transaction->sale_price, 2, ',', ' ') }} DH</strong>
                            </td>

                            {{-- Montant réservation --}}
                            <td>
                                @if($transaction->reservation_amount > 0 && in_array($transaction->status, ['reservation', 'contrat_signe', 'paiement', 'vendu'], true))
                                    <span class="text-warning fw-semibold">{{ number_format($transaction->reservation_amount, 2, ',', ' ') }} DH</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Statut --}}
                            <td>
                                <span class="tx-badge {{ $st['class'] }}">
                                    {{ $st['label'] }}
                                </span>
                            </td>

                            {{-- Date création --}}
                            <td class="text-muted small">
                                {{ $transaction->created_at->format('d/m/Y') }}
                            </td>

                            {{-- Actions --}}
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    @can('transactions.view', $transaction)
                                        <a href="{{ route('transactions.show', $transaction) }}" class="action-btn" title="Voir les détails">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan

                                    @can('transactions.edit', $transaction)
                                        <a href="{{ route('transactions.edit', $transaction) }}" class="action-btn" title="Modifier la transaction">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan

                                    @can('transactions.delete', $transaction)
                                        <form action="{{ route('transactions.destroy', $transaction) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirmer la suppression de cette transaction ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn delete" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-2 d-block mb-2 text-muted"></i>
                                Aucune transaction trouvée correspondant aux critères.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-3 py-3 border-top">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>

@endsection
