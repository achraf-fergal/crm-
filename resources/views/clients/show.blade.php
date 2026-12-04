@extends('layouts.admin-pro')

@section('page-eyebrow', 'Clients')
@section('page-title', 'Fiche Client : ' . $client->full_name)

@section('content')

<style>
    .client-dashboard {
        --emerald: #1F4739;
        --emerald-dark: #153429;
        --emerald-light: #E8F0EC;
        --gold: #C9A227;
        --gold-light: #FBF5E6;
        --gold-border: #E8D394;
        --clay: #B5533C;
        --clay-light: #FCECE9;
        --porcelain: #F8F9F8;
        --surface: #FFFFFF;
        --line: #E5E9E6;
        --text: #1C2420;
        --text-muted: #66726B;
        --font-serif: "Playfair Display", Georgia, serif;
    }

    .client-dashboard .top-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .client-dashboard .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--text-muted);
        font-size: .88rem;
        font-weight: 600;
        text-decoration: none;
        padding: 6px 12px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid var(--line);
        transition: all .2s;
    }
    .client-dashboard .btn-back:hover {
        color: var(--emerald);
        border-color: var(--emerald);
        background: var(--emerald-light);
    }

    /* Client Header Card */
    .client-header-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 16px;
        border-left: 4px solid var(--gold);
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }

    .client-avatar-badge {
        width: 58px;
        height: 58px;
        border-radius: 14px;
        background: var(--emerald-light);
        color: var(--emerald);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.4rem;
        letter-spacing: -0.5px;
    }

    /* Metric Cards */
    .kpi-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 18px 20px;
        transition: transform .2s, box-shadow .2s;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(31,71,57,0.08);
    }
    .kpi-card .kpi-label {
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--text-muted);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .kpi-card .kpi-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--emerald);
        line-height: 1.2;
    }
    .kpi-card .kpi-sub {
        font-size: .8rem;
        color: var(--text-muted);
        margin-top: 4px;
    }

    /* Section Cards */
    .section-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 16px;
        margin-bottom: 24px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.02);
    }
    .section-card-header {
        background: #fff;
        border-bottom: 1px solid var(--line);
        padding: 18px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .section-card-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--emerald);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .section-card-title i {
        font-size: 1.2rem;
        color: var(--gold);
    }
    .section-card-body {
        padding: 24px;
    }

    /* Info Fields */
    .info-label {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    .info-value-box {
        background: var(--porcelain);
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 10px 14px;
        font-size: .92rem;
        color: var(--text);
        min-height: 44px;
        display: flex;
        align-items: center;
    }
    .info-value-box.multiline {
        min-height: 80px;
        align-items: flex-start;
        white-space: pre-wrap;
    }

    /* Badges */
    .badge-pill-custom {
        padding: 5px 12px;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .badge-prospect {
        background: #FEF3C7;
        color: #92400E;
        border: 1px solid #FCD34D;
    }
    .badge-client {
        background: #D1FAE5;
        color: #065F46;
        border: 1px solid #6EE7B7;
    }
    .badge-active {
        background: #E8F5E9;
        color: #2E7D32;
    }
    .badge-inactive {
        background: #F5F5F5;
        color: #616161;
    }

    /* Transaction Status Badges */
    .status-badge {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        display: inline-block;
    }
    .status-badge.status-vendu {
        background: #D1FAE5;
        color: #065F46;
        border: 1px solid #A7F3D0;
    }
    .status-badge.status-reservation,
    .status-badge.status-contrat_signe,
    .status-badge.status-paiement {
        background: #FEF3C7;
        color: #B45309;
        border: 1px solid #FDE68A;
    }
    .status-badge.status-prospect,
    .status-badge.status-negociation {
        background: #E0E7FF;
        color: #3730A3;
        border: 1px solid #C7D2FE;
    }
    .status-badge.status-annule {
        background: #FEE2E2;
        color: #991B1B;
        border: 1px solid #FECACA;
    }

    /* Property Cards in Section */
    .property-item-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 16px;
        background: #fff;
        margin-bottom: 14px;
        transition: border-color .2s, box-shadow .2s;
    }
    .property-item-card:hover {
        border-color: var(--gold);
        box-shadow: 0 4px 12px rgba(0,0,0,0.04);
    }
    .property-item-card .prop-title {
        font-weight: 700;
        font-size: 1rem;
        color: var(--emerald);
        text-decoration: none;
    }
    .property-item-card .prop-title:hover {
        color: var(--gold);
    }
    .property-specs {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 8px;
        font-size: .84rem;
        color: var(--text-muted);
    }
    .property-specs span {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* Nav Pills for Tabs */
    .client-nav-tabs .nav-link {
        color: var(--text-muted);
        font-weight: 600;
        font-size: .88rem;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 18px;
        background: transparent;
        border-radius: 0;
    }
    .client-nav-tabs .nav-link.active {
        color: var(--emerald);
        border-bottom: 2px solid var(--gold);
        font-weight: 700;
    }

    /* Empty States */
    .empty-state-box {
        text-align: center;
        padding: 36px 20px;
        color: var(--text-muted);
        background: var(--porcelain);
        border-radius: 12px;
        border: 1px dashed var(--line);
    }
    .empty-state-box i {
        font-size: 2.2rem;
        color: #A0ABA4;
        margin-bottom: 10px;
        display: block;
    }

    /* Buttons */
    .btn-action-emerald {
        background: var(--emerald);
        color: #fff;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 16px;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .86rem;
        text-decoration: none;
    }
    .btn-action-emerald:hover {
        background: var(--emerald-dark);
        color: #fff;
    }
    .btn-action-gold {
        background: var(--gold);
        color: var(--emerald-dark);
        font-weight: 700;
        border-radius: 8px;
        padding: 8px 16px;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .86rem;
        text-decoration: none;
    }
    .btn-action-gold:hover {
        background: #d8b233;
        color: var(--emerald-dark);
    }
    .btn-action-outline {
        background: #fff;
        color: var(--text);
        border: 1px solid var(--line);
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .86rem;
        text-decoration: none;
    }
    .btn-action-outline:hover {
        border-color: var(--emerald);
        color: var(--emerald);
        background: var(--emerald-light);
    }
</style>

<div class="container-fluid client-dashboard px-0">

    {{-- Top Navigation & Actions --}}
    <div class="top-nav">
        <div>
            <a href="{{ route('clients.index') }}" class="btn-back">
                <i class="bi bi-arrow-left"></i>
                Retour à la liste des clients
            </a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($client->phone)
                <a href="tel:{{ $client->phone }}" class="btn-action-outline" title="Appeler le client">
                    <i class="bi bi-telephone-fill text-success"></i>
                    Appeler
                </a>
            @endif

            @if($client->email)
                <a href="mailto:{{ $client->email }}" class="btn-action-outline" title="Envoyer un e-mail">
                    <i class="bi bi-envelope-fill text-primary"></i>
                    E-mail
                </a>
            @endif

            @can('appointments.create')
                <a href="{{ route('appointments.create', ['client_id' => $client->id]) }}" class="btn-action-outline">
                    <i class="bi bi-calendar-plus text-warning"></i>
                    Nouveau RDV
                </a>
            @endcan

            @can('transactions.create')
                <a href="{{ route('transactions.create', ['client_id' => $client->id]) }}" class="btn-action-gold">
                    <i class="bi bi-plus-circle"></i>
                    Nouvelle Transaction
                </a>
            @endcan

            @can('clients.edit')
                <a href="{{ route('clients.edit', $client) }}" class="btn-action-emerald">
                    <i class="bi bi-pencil-square"></i>
                    Modifier
                </a>
            @endcan
        </div>
    </div>

    {{-- Client Header Card --}}
    <div class="client-header-card">
        <div class="row align-items-center g-3">
            <div class="col-auto">
                <div class="client-avatar-badge">
                    {{ strtoupper(substr($client->first_name, 0, 1) . substr($client->last_name, 0, 1)) }}
                </div>
            </div>
            <div class="col">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <h3 class="mb-0 fw-bold" style="color:var(--emerald);">{{ $client->full_name }}</h3>
                    <span class="badge bg-secondary" style="font-family:monospace; font-size:.82rem;">{{ $client->reference }}</span>

                    @if($client->status === 'prospect')
                        <span class="badge-pill-custom badge-prospect">
                            <i class="bi bi-binoculars"></i> Prospect
                        </span>
                    @else
                        <span class="badge-pill-custom badge-client">
                            <i class="bi bi-check-circle-fill"></i> Client Acquéreur
                        </span>
                    @endif

                    @if($client->is_active)
                        <span class="badge-pill-custom badge-active">
                            <i class="bi bi-circle-fill" style="font-size:7px;"></i> Actif
                        </span>
                    @else
                        <span class="badge-pill-custom badge-inactive">
                            <i class="bi bi-dash-circle"></i> Inactif
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap gap-4 text-muted small mt-2">
                    @if($client->phone)
                        <div><i class="bi bi-telephone me-1 text-success"></i> <strong>{{ $client->phone }}</strong></div>
                    @endif
                    @if($client->email)
                        <div><i class="bi bi-envelope me-1 text-primary"></i> {{ $client->email }}</div>
                    @endif
                    @if($client->city)
                        <div><i class="bi bi-geo-alt me-1 text-danger"></i> {{ $client->city }}</div>
                    @endif
                    @if($client->assignedTo)
                        <div><i class="bi bi-person-badge me-1 text-warning"></i> Commercial : <strong>{{ $client->assignedTo->name }}</strong></div>
                    @endif
                    <div><i class="bi bi-calendar3 me-1"></i> Fiche créée le {{ $client->created_at->format('d/m/Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Cards Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid #059669;">
                <div>
                    <div class="kpi-label">
                        <span>Biens Achetés</span>
                        <i class="bi bi-bag-check text-success"></i>
                    </div>
                    <div class="kpi-value text-success">{{ $metrics['purchases_count'] }}</div>
                </div>
                <div class="kpi-sub">{{ number_format($metrics['total_purchases_amount'], 0, ',', ' ') }} DH</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid #D97706;">
                <div>
                    <div class="kpi-label">
                        <span>Réservations</span>
                        <i class="bi bi-bookmark-star text-warning"></i>
                    </div>
                    <div class="kpi-value" style="color:#D97706;">{{ $metrics['reservations_count'] }}</div>
                </div>
                <div class="kpi-sub">Acomptes : {{ number_format($metrics['total_reservations_amount'], 0, ',', ' ') }} DH</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid #4F46E5;">
                <div>
                    <div class="kpi-label">
                        <span>Opportunités</span>
                        <i class="bi bi-graph-up text-primary"></i>
                    </div>
                    <div class="kpi-value" style="color:#4F46E5;">{{ $metrics['opportunities_count'] }}</div>
                </div>
                <div class="kpi-sub">En négociation / prospect</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid #0891B2;">
                <div>
                    <div class="kpi-label">
                        <span>Visites faites</span>
                        <i class="bi bi-eye text-info"></i>
                    </div>
                    <div class="kpi-value" style="color:#0891B2;">{{ $metrics['visits_count'] }}</div>
                </div>
                <div class="kpi-sub">Comptes rendus rédigés</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid #8B5CF6;">
                <div>
                    <div class="kpi-label">
                        <span>RDV à venir</span>
                        <i class="bi bi-calendar-event text-secondary"></i>
                    </div>
                    <div class="kpi-value" style="color:#8B5CF6;">{{ $metrics['upcoming_appointments_count'] }}</div>
                </div>
                <div class="kpi-sub">Planifiés & confirmés</div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="kpi-card" style="border-top: 3px solid var(--gold);">
                <div>
                    <div class="kpi-label">
                        <span>Budget Client</span>
                        <i class="bi bi-cash-stack" style="color:var(--gold);"></i>
                    </div>
                    <div class="kpi-value" style="font-size:1.2rem; color:var(--emerald);">
                        {{ number_format($client->budget, 0, ',', ' ') }} <small style="font-size:.75rem;">DH</small>
                    </div>
                </div>
                <div class="kpi-sub">{{ $client->propertyType->name ?? 'Tous types' }}</div>
            </div>
        </div>
    </div>

    {{-- SECTION: BIENS RÉSERVÉS (DÉDIÉ) --}}
    <div class="section-card" id="section-reservations" style="border-left: 4px solid #D97706;">
        <div class="section-card-header">
            <h5 class="section-card-title">
                <i class="bi bi-bookmark-check-fill" style="color:#D97706;"></i>
                Biens actuellement réservés
                <span class="badge rounded-pill bg-warning text-dark ms-2">{{ $reservations->count() }}</span>
            </h5>
            @can('transactions.create')
                <a href="{{ route('transactions.create', ['client_id' => $client->id]) }}" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-plus-circle me-1"></i> Réserver un autre bien
                </a>
            @endcan
        </div>
        <div class="section-card-body">
            @forelse($reservations as $tx)
                @php
                    $prop = $tx->property;
                    $statusLabels = [
                        'reservation' => 'Réservation en cours',
                        'contrat_signe' => 'Contrat sous seing privé signé',
                        'paiement' => 'Paiement / Déblocage en cours',
                    ];
                @endphp
                <div class="property-item-card">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-5">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-secondary font-monospace">{{ $prop->reference ?? 'Sans réf' }}</span>
                                @if($prop && $prop->maquette_reference)
                                    <span class="badge bg-light text-dark border font-monospace" title="Référence Maquette 3D">
                                        <i class="bi bi-box me-1"></i>{{ $prop->maquette_reference }}
                                    </span>
                                @endif
                                <span class="status-badge status-{{ $tx->status }}">
                                    {{ $statusLabels[$tx->status] ?? ucfirst($tx->status) }}
                                </span>
                            </div>
                            <h6 class="mb-1">
                                @if($prop)
                                    <a href="{{ route('properties.show', $prop) }}" class="prop-title">
                                        {{ $prop->title ?: 'Appartement ' . ($prop->apartment_number ?? $prop->reference) }}
                                    </a>
                                @else
                                    <span class="text-muted">Bien non spécifié</span>
                                @endif
                            </h6>
                            <div class="small text-muted">
                                <i class="bi bi-building me-1"></i>
                                <strong>{{ $prop?->phase?->project?->name ?? 'Projet non assigné' }}</strong>
                                @if($prop?->phase)
                                    — {{ $prop->phase->name }}
                                @endif
                                @if($prop?->building)
                                    (Imm. {{ $prop->building }})
                                @endif
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="property-specs">
                                @if($prop?->architectural_type)
                                    <span><i class="bi bi-door-closed text-primary"></i> <strong>Type :</strong> {{ $prop->architectural_type }}</span>
                                @endif
                                @if($prop?->floor !== null)
                                    <span><i class="bi bi-layers text-secondary"></i> <strong>Étage :</strong> {{ $prop->floor == 0 ? 'RDC' : $prop->floor }}</span>
                                @endif
                                @if($prop?->surface)
                                    <span><i class="bi bi-arrows-fullscreen text-info"></i> <strong>Surface :</strong> {{ $prop->surface }} m²</span>
                                @endif
                                @if($prop?->surface_habitable)
                                    <span><i class="bi bi-house-door"></i> Hab. {{ $prop->surface_habitable }} m²</span>
                                @endif
                            </div>
                            <div class="mt-2 small">
                                <span class="text-muted">Montant réservation versé :</span>
                                <strong class="text-warning fs-6 ms-1">{{ number_format($tx->reservation_amount, 2, ',', ' ') }} DH</strong>
                                <span class="text-muted ms-2">/ Prix convenu :</span>
                                <strong class="text-dark ms-1">{{ number_format($tx->sale_price, 2, ',', ' ') }} DH</strong>
                            </div>
                        </div>

                        <div class="col-lg-3 text-lg-end">
                            <div class="small text-muted mb-2">
                                <div><i class="bi bi-receipt me-1"></i> Trans : <code>{{ $tx->reference }}</code></div>
                                <div><i class="bi bi-person me-1"></i> Agent : {{ $tx->user->name ?? 'N/A' }}</div>
                                @if($tx->contract_signed_at)
                                    <div><i class="bi bi-pen me-1"></i> Contrat : {{ $tx->contract_signed_at->format('d/m/Y') }}</div>
                                @else
                                    <div><i class="bi bi-clock me-1"></i> Créée le : {{ $tx->created_at->format('d/m/Y') }}</div>
                                @endif
                            </div>
                            <div class="d-inline-flex gap-2">
                                @can('transactions.view', $tx)
                                    <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-file-earmark-text me-1"></i> Détail Transaction
                                    </a>
                                @endcan
                                @if($prop)
                                    <a href="{{ route('properties.show', $prop) }}" class="btn btn-sm btn-outline-secondary" title="Fiche du bien">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state-box">
                    <i class="bi bi-bookmark-dash"></i>
                    <p class="mb-1 fw-semibold">Aucun bien réservé pour le moment</p>
                    <p class="small text-muted mb-3">Le client n'a pas de réservation active en cours sur un lot immobilier.</p>
                    @can('transactions.create')
                        <a href="{{ route('transactions.create', ['client_id' => $client->id]) }}" class="btn btn-sm btn-action-gold">
                            <i class="bi bi-plus-circle me-1"></i> Créer une réservation
                        </a>
                    @endcan
                </div>
            @endforelse
        </div>
    </div>

    {{-- SECTION: BIENS ACHETÉS (DÉDIÉ) --}}
    <div class="section-card" id="section-achats" style="border-left: 4px solid #059669;">
        <div class="section-card-header">
            <h5 class="section-card-title">
                <i class="bi bi-bag-check-fill" style="color:#059669;"></i>
                Biens achetés (Actes finalisés & Ventes conclues)
                <span class="badge rounded-pill bg-success ms-2">{{ $purchases->count() }}</span>
            </h5>
            <div class="text-success fw-bold">
                Total investi : {{ number_format($metrics['total_purchases_amount'], 2, ',', ' ') }} DH
            </div>
        </div>
        <div class="section-card-body">
            @forelse($purchases as $tx)
                @php $prop = $tx->property; @endphp
                <div class="property-item-card" style="border-left: 3px solid #059669;">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-5">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-secondary font-monospace">{{ $prop->reference ?? 'Sans réf' }}</span>
                                @if($prop && $prop->maquette_reference)
                                    <span class="badge bg-light text-dark border font-monospace">
                                        <i class="bi bi-box me-1"></i>{{ $prop->maquette_reference }}
                                    </span>
                                @endif
                                <span class="status-badge status-vendu">
                                    <i class="bi bi-check2-circle me-1"></i> Vendu / Acheté
                                </span>
                            </div>
                            <h6 class="mb-1">
                                @if($prop)
                                    <a href="{{ route('properties.show', $prop) }}" class="prop-title">
                                        {{ $prop->title ?: 'Appartement ' . ($prop->apartment_number ?? $prop->reference) }}
                                    </a>
                                @else
                                    <span class="text-muted">Bien</span>
                                @endif
                            </h6>
                            <div class="small text-muted">
                                <i class="bi bi-building me-1"></i>
                                <strong>{{ $prop?->phase?->project?->name ?? 'Projet' }}</strong>
                                @if($prop?->phase) — {{ $prop->phase->name }} @endif
                                @if($prop?->building) (Imm. {{ $prop->building }}) @endif
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="property-specs">
                                @if($prop?->architectural_type)
                                    <span><i class="bi bi-door-closed text-primary"></i> <strong>Type :</strong> {{ $prop->architectural_type }}</span>
                                @endif
                                @if($prop?->floor !== null)
                                    <span><i class="bi bi-layers text-secondary"></i> <strong>Étage :</strong> {{ $prop->floor == 0 ? 'RDC' : $prop->floor }}</span>
                                @endif
                                @if($prop?->surface)
                                    <span><i class="bi bi-arrows-fullscreen text-info"></i> <strong>Surface :</strong> {{ $prop->surface }} m²</span>
                                @endif
                            </div>
                            <div class="mt-2">
                                <span class="text-muted small">Prix d'acquisition :</span>
                                <strong class="text-success fs-5 ms-1">{{ number_format($tx->sale_price, 2, ',', ' ') }} DH</strong>
                            </div>
                        </div>

                        <div class="col-lg-3 text-lg-end">
                            <div class="small text-muted mb-2">
                                <div><i class="bi bi-calendar-check text-success me-1"></i> Vendu le : <strong>{{ $tx->sold_at ? $tx->sold_at->format('d/m/Y') : ($tx->updated_at ? $tx->updated_at->format('d/m/Y') : '—') }}</strong></div>
                                @if($tx->paymentMethod)
                                    <div><i class="bi bi-credit-card me-1"></i> Paiement : {{ $tx->paymentMethod->name }}</div>
                                @endif
                                <div><i class="bi bi-person me-1"></i> Agent : {{ $tx->user->name ?? 'N/A' }}</div>
                            </div>
                            <div class="d-inline-flex gap-2">
                                @can('transactions.view', $tx)
                                    <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-receipt me-1"></i> Facturation / Acte
                                    </a>
                                @endcan
                                @if($prop)
                                    <a href="{{ route('properties.show', $prop) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state-box">
                    <i class="bi bi-bag-x"></i>
                    <p class="mb-1 fw-semibold">Aucun achat finalisé enregistré</p>
                    <p class="small text-muted mb-0">Les transactions confirmées au statut "Vendu" s'afficheront automatiquement ici.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- SECTION: OPPORTUNITÉS COMMERCIALES EN COURS --}}
    @if($opportunities->count() > 0)
    <div class="section-card" id="section-opportunites" style="border-left: 4px solid #4F46E5;">
        <div class="section-card-header">
            <h5 class="section-card-title">
                <i class="bi bi-graph-up-arrow" style="color:#4F46E5;"></i>
                Opportunités & Négociations en cours
                <span class="badge rounded-pill bg-primary ms-2">{{ $opportunities->count() }}</span>
            </h5>
        </div>
        <div class="section-card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead style="background:var(--porcelain); font-size:.74rem; text-transform:uppercase; color:var(--text-muted);">
                        <tr>
                            <th class="ps-4">Référence</th>
                            <th>Bien ciblé</th>
                            <th>Projet / Phase</th>
                            <th>Prix proposé / Budget</th>
                            <th>Statut</th>
                            <th>Commercial</th>
                            <th>Dernière MAJ</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($opportunities as $tx)
                            @php $prop = $tx->property; @endphp
                            <tr>
                                <td class="ps-4 font-monospace fw-semibold">{{ $tx->reference }}</td>
                                <td>
                                    @if($prop)
                                        <a href="{{ route('properties.show', $prop) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                            {{ $prop->reference }}
                                        </a>
                                        <div class="small text-muted">{{ $prop->propertyType->name ?? '' }} {{ $prop->architectural_type ? '('.$prop->architectural_type.')' : '' }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ $prop?->phase?->project?->name ?? '—' }}</span>
                                    <div class="small text-muted">{{ $prop?->phase?->name ?? '' }}</div>
                                </td>
                                <td>
                                    <span class="fw-bold" style="color:var(--emerald);">{{ number_format($tx->sale_price, 2, ',', ' ') }} DH</span>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $tx->status }}">
                                        {{ $tx->status === 'prospect' ? 'Prospect Intéressé' : 'En Négociation' }}
                                    </span>
                                </td>
                                <td>{{ $tx->user->name ?? '—' }}</td>
                                <td class="text-muted small">{{ $tx->updated_at->format('d/m/Y') }}</td>
                                <td class="text-end pe-4">
                                    @can('transactions.view', $tx)
                                        <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-primary" title="Voir l'opportunité">
                                            <i class="bi bi-arrow-right"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Main Content Grid: Profil commercial (Left) & Historique visites / RDV (Right) --}}
    <div class="row g-4">
        {{-- LEFT COLUMN: Profil & Critères de Recherche --}}
        <div class="col-lg-6">
            {{-- Profil & Coordonnées --}}
            <div class="section-card">
                <div class="section-card-header">
                    <h5 class="section-card-title">
                        <i class="bi bi-person-lines-fill"></i>
                        Profil & Coordonnées Client
                    </h5>
                    @can('clients.edit')
                        <a href="{{ route('clients.edit', $client) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil me-1"></i> Modifier
                        </a>
                    @endcan
                </div>
                <div class="section-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-label">Référence Client</div>
                            <div class="info-value-box font-monospace fw-semibold">{{ $client->reference }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Statut Commercial</div>
                            <div class="info-value-box">
                                @if($client->status === 'prospect')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-binoculars me-1"></i> Prospect</span>
                                @else
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Client</span>
                                @endif
                                <span class="ms-2 small text-muted">({{ $client->is_active ? 'Actif' : 'Inactif' }})</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">Nom</div>
                            <div class="info-value-box fw-semibold">{{ $client->last_name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Prénom</div>
                            <div class="info-value-box fw-semibold">{{ $client->first_name }}</div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">Téléphone</div>
                            <div class="info-value-box">
                                @if($client->phone)
                                    <a href="tel:{{ $client->phone }}" class="text-decoration-none fw-semibold" style="color:var(--emerald);">
                                        <i class="bi bi-telephone me-1 text-success"></i> {{ $client->phone }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Adresse E-mail</div>
                            <div class="info-value-box">
                                @if($client->email)
                                    <a href="mailto:{{ $client->email }}" class="text-decoration-none text-truncate" style="color:var(--emerald);">
                                        <i class="bi bi-envelope me-1 text-primary"></i> {{ $client->email }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">Ville / Secteur</div>
                            <div class="info-value-box">{{ $client->city ?: 'Non précisée' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Commercial Assigné</div>
                            <div class="info-value-box fw-semibold">
                                <i class="bi bi-person-badge me-2 text-warning"></i>
                                {{ $client->assignedTo->name ?? 'Non assigné' }}
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="info-label">Adresse Postale</div>
                            <div class="info-value-box multiline">
                                {{ $client->address ?: 'Aucune adresse renseignée.' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Critères de recherche & Historique Marketing --}}
            <div class="section-card">
                <div class="section-card-header">
                    <h5 class="section-card-title">
                        <i class="bi bi-sliders"></i>
                        Critères de Recherche & Origine
                    </h5>
                </div>
                <div class="section-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-label">Budget Prévu</div>
                            <div class="info-value-box fw-bold text-success fs-6">
                                <i class="bi bi-wallet2 me-2"></i>
                                {{ number_format($client->budget, 2, ',', ' ') }} DH
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Type de bien recherché</div>
                            <div class="info-value-box fw-semibold">
                                <i class="bi bi-house me-2 text-muted"></i>
                                {{ $client->propertyType->name ?? 'Non précisé' }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">Source du prospect</div>
                            <div class="info-value-box">
                                @if($client->clientSource)
                                    <span class="badge" style="background-color:{{ $client->clientSource->color }}; color:#fff;">
                                        {{ $client->clientSource->name }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Campagne Marketing</div>
                            <div class="info-value-box">{{ $client->campaign->name ?? 'Aucune campagne' }}</div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">Dernier Contact</div>
                            <div class="info-value-box">
                                <i class="bi bi-calendar-event me-2 text-info"></i>
                                {{ $client->last_contact_at?->format('d/m/Y') ?? 'Non renseigné' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Date d'inscription</div>
                            <div class="info-value-box">
                                <i class="bi bi-clock-history me-2 text-muted"></i>
                                {{ $client->created_at->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        @if($client->notes)
                        <div class="col-12">
                            <div class="info-label">Remarques & Préférences Client</div>
                            <div class="info-value-box multiline" style="background:#FFFDF5; border-color:var(--gold-border);">
                                <i class="bi bi-quote text-warning me-1"></i>{{ $client->notes }}
                            </div>
                        </div>
                        @endif

                        {{-- Custom Fields --}}
                        @if($client->fieldValues && $client->fieldValues->count())
                            <div class="col-12"><hr class="my-2"></div>
                            @foreach($client->fieldValues as $fieldValue)
                                <div class="col-md-6">
                                    <div class="info-label">{{ $fieldValue->clientField->name ?? 'Champ' }}</div>
                                    <div class="info-value-box">{{ $fieldValue->value ?: '—' }}</div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Visites, Rendez-vous & Historique commercial --}}
        <div class="col-lg-6">
            {{-- Tabs for Visits & Appointments --}}
            <div class="section-card">
                <div class="section-card-header pb-0 border-bottom-0">
                    <ul class="nav nav-tabs client-nav-tabs" id="clientTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="visits-tab" data-bs-toggle="tab" data-bs-target="#tab-visits" type="button" role="tab">
                                <i class="bi bi-eye-fill me-1" style="color:var(--gold);"></i>
                                Visites Effectuées ({{ $visitReports->count() }})
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="appointments-tab" data-bs-toggle="tab" data-bs-target="#tab-appointments" type="button" role="tab">
                                <i class="bi bi-calendar3 me-1 text-primary"></i>
                                Rendez-vous ({{ $appointments->count() }})
                            </button>
                        </li>
                    </ul>
                    @can('appointments.create')
                        <a href="{{ route('appointments.create', ['client_id' => $client->id]) }}" class="btn btn-sm btn-action-outline mb-2">
                            <i class="bi bi-calendar-plus me-1"></i> Planifier RDV
                        </a>
                    @endcan
                </div>

                <div class="tab-content" id="clientTabsContent">
                    {{-- TAB 1: VISITES EFFECTUÉES --}}
                    <div class="tab-pane fade show active" id="tab-visits" role="tabpanel">
                        <div class="section-card-body p-0">
                            @if($visitReports->isEmpty())
                                <div class="p-4">
                                    <div class="empty-state-box">
                                        <i class="bi bi-clipboard-x"></i>
                                        <p class="mb-1 fw-semibold">Aucune visite effectuée enregistrée</p>
                                        <p class="small text-muted mb-0">Les comptes rendus de visite complétés par les commerciaux s'afficheront ici.</p>
                                    </div>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead style="background:var(--porcelain); font-size:.74rem; text-transform:uppercase; color:var(--text-muted);">
                                            <tr>
                                                <th class="ps-3">Bien / RDV</th>
                                                <th>Agent</th>
                                                <th>Date</th>
                                                <th>Intérêt</th>
                                                <th>Prochaine action / Relance</th>
                                                <th class="text-end pe-3">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($visitReports as $report)
                                                @php
                                                    $interestColors = [
                                                        'Très intéressé' => ['bg' => '#D1FAE5', 'color' => '#065F46'],
                                                        'Intéressé'       => ['bg' => '#FEF3C7', 'color' => '#92400E'],
                                                        'À réfléchir'     => ['bg' => '#F3F4F6', 'color' => '#4B5563'],
                                                        'Pas intéressé'   => ['bg' => '#FEE2E2', 'color' => '#991B1B'],
                                                    ];
                                                    $ic = $interestColors[$report->interest_level] ?? ['bg' => '#F3F4F6', 'color' => '#4B5563'];
                                                    $apt = $report->appointment;
                                                    $prop = $apt?->property;
                                                @endphp
                                                <tr>
                                                    <td class="ps-3">
                                                        @if($prop)
                                                            <a href="{{ route('properties.show', $prop) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                                                {{ $prop->reference }}
                                                            </a>
                                                            <div class="small text-muted">{{ $prop->phase?->project?->name ?? '' }}</div>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                        <div class="small font-monospace text-muted">{{ $apt?->reference }}</div>
                                                    </td>
                                                    <td class="small">{{ $apt?->user?->name ?? '—' }}</td>
                                                    <td class="small">
                                                        {{ $apt?->appointment_date ? $apt->appointment_date->format('d/m/Y') : $report->created_at->format('d/m/Y') }}
                                                        <div>
                                                            @if($report->client_present)
                                                                <span class="badge bg-success-subtle text-success small" style="font-size:10px;">Présent</span>
                                                            @else
                                                                <span class="badge bg-danger-subtle text-danger small" style="font-size:10px;">Absent</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge" style="background:{{ $ic['bg'] }}; color:{{ $ic['color'] }}; font-weight:700;">
                                                            {{ $report->interest_level }}
                                                        </span>
                                                    </td>
                                                    <td class="small">
                                                        @if($report->next_action)
                                                            <div class="fw-semibold text-truncate" style="max-width:180px;">{{ $report->next_action }}</div>
                                                        @endif
                                                        @if($report->follow_up_date)
                                                            <div class="text-muted"><i class="bi bi-clock me-1 text-warning"></i>Relance : {{ $report->follow_up_date->format('d/m/Y') }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="text-end pe-3">
                                                        @can('visit_reports.view')
                                                            <a href="{{ route('visit-reports.show', $report) }}" class="btn btn-sm btn-outline-secondary" title="Voir le compte-rendu">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- TAB 2: TOUS LES RENDEZ-VOUS --}}
                    <div class="tab-pane fade" id="tab-appointments" role="tabpanel">
                        <div class="section-card-body p-0">
                            @if($appointments->isEmpty())
                                <div class="p-4">
                                    <div class="empty-state-box">
                                        <i class="bi bi-calendar-x"></i>
                                        <p class="mb-1 fw-semibold">Aucun rendez-vous enregistré</p>
                                        <p class="small text-muted mb-0">Planifiez un rendez-vous pour faire visiter des biens à ce client.</p>
                                    </div>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead style="background:var(--porcelain); font-size:.74rem; text-transform:uppercase; color:var(--text-muted);">
                                            <tr>
                                                <th class="ps-3">Réf / Bien</th>
                                                <th>Date & Heure</th>
                                                <th>Agent</th>
                                                <th>Statut</th>
                                                <th class="text-end pe-3">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($appointments as $apt)
                                                <tr>
                                                    <td class="ps-3">
                                                        <div class="font-monospace fw-semibold">{{ $apt->reference }}</div>
                                                        @if($apt->property)
                                                            <div class="small">
                                                                <a href="{{ route('properties.show', $apt->property) }}" class="text-decoration-none" style="color:var(--emerald);">
                                                                    {{ $apt->property->reference }} ({{ $apt->property->phase?->project?->name ?? '' }})
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="small">
                                                        <strong>{{ $apt->appointment_date ? $apt->appointment_date->format('d/m/Y') : '—' }}</strong>
                                                        @if($apt->start_time)
                                                            <div class="text-muted">{{ $apt->start_time }} {{ $apt->end_time ? 'à '.$apt->end_time : '' }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="small">{{ $apt->user->name ?? '—' }}</td>
                                                    <td>
                                                        @php
                                                            $statusClasses = [
                                                                'planifie' => 'bg-info text-dark',
                                                                'confirme' => 'bg-primary text-white',
                                                                'termine' => 'bg-success text-white',
                                                                'annule' => 'bg-danger text-white',
                                                            ];
                                                        @endphp
                                                        <span class="badge {{ $statusClasses[$apt->status] ?? 'bg-secondary' }}">
                                                            {{ ucfirst($apt->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end pe-3">
                                                        @can('appointments.view', $apt)
                                                            <a href="{{ route('appointments.show', $apt) }}" class="btn btn-sm btn-outline-secondary" title="Détail du RDV">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Notes Internes morphMany --}}
            <div class="section-card">
                <div class="section-card-header">
                    <h5 class="section-card-title">
                        <i class="bi bi-sticky-fill" style="color:var(--gold);"></i>
                        Notes Internes & Historique d'Échanges
                    </h5>
                </div>
                <div class="section-card-body pt-2">
                    @include('components.notes-section', ['noteable' => $client, 'type' => 'client'])
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION: HISTORIQUE CHRONOLOGIQUE COMPLET DES TRANSACTIONS --}}
    <div class="section-card mt-4">
        <div class="section-card-header">
            <h5 class="section-card-title">
                <i class="bi bi-clock-history"></i>
                Historique Complet de Toutes les Transactions
                <span class="badge rounded-pill bg-secondary ms-2">{{ $allTransactions->count() }}</span>
            </h5>
            @can('transactions.create')
                <a href="{{ route('transactions.create', ['client_id' => $client->id]) }}" class="btn btn-sm btn-action-gold">
                    <i class="bi bi-plus-circle me-1"></i> Nouvelle Transaction
                </a>
            @endcan
        </div>
        <div class="section-card-body p-0">
            @if($allTransactions->isEmpty())
                <div class="p-4">
                    <div class="empty-state-box">
                        <i class="bi bi-folder-x"></i>
                        <p class="mb-1 fw-semibold">Aucune transaction enregistrée pour ce client</p>
                        <p class="small text-muted mb-0">Toutes les réservations, compromis, actes de vente ou annulations seront récapitulés ici.</p>
                    </div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background:var(--porcelain); font-size:.74rem; text-transform:uppercase; color:var(--text-muted);">
                            <tr>
                                <th class="ps-4">Réf Transaction</th>
                                <th>Bien Immobilier</th>
                                <th>Projet / Phase</th>
                                <th>Prix Convenu</th>
                                <th>Acompte Versé</th>
                                <th>Statut</th>
                                <th>Mode Paiement</th>
                                <th>Commercial</th>
                                <th>Date</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allTransactions as $tx)
                                @php $prop = $tx->property; @endphp
                                <tr>
                                    <td class="ps-4 font-monospace fw-semibold">{{ $tx->reference }}</td>
                                    <td>
                                        @if($prop)
                                            <a href="{{ route('properties.show', $prop) }}" class="fw-semibold text-decoration-none" style="color:var(--emerald);">
                                                {{ $prop->reference }}
                                            </a>
                                            @if($prop->maquette_reference)
                                                <span class="badge bg-light text-dark border small ms-1">{{ $prop->maquette_reference }}</span>
                                            @endif
                                            <div class="small text-muted">{{ $prop->propertyType->name ?? '' }} {{ $prop->architectural_type ? '('.$prop->architectural_type.')' : '' }}</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $prop?->phase?->project?->name ?? '—' }}</span>
                                        <div class="small text-muted">{{ $prop?->phase?->name ?? '' }}</div>
                                    </td>
                                    <td>
                                        <span class="fw-bold" style="color:var(--emerald);">
                                            {{ number_format($tx->sale_price, 2, ',', ' ') }} DH
                                        </span>
                                    </td>
                                    <td>
                                        @if($tx->reservation_amount > 0)
                                            <span class="text-warning fw-semibold">{{ number_format($tx->reservation_amount, 2, ',', ' ') }} DH</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="status-badge status-{{ $tx->status }}">
                                            {{ match($tx->status) {
                                                'vendu' => 'Vendu',
                                                'reservation' => 'Réservé',
                                                'contrat_signe' => 'Contrat signé',
                                                'paiement' => 'Paiement',
                                                'prospect' => 'Prospect',
                                                'negociation' => 'Négociation',
                                                'annule' => 'Annulé',
                                                default => ucfirst($tx->status)
                                            } }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $tx->paymentMethod->name ?? '—' }}</td>
                                    <td class="small">{{ $tx->user->name ?? '—' }}</td>
                                    <td class="small text-muted">
                                        {{ $tx->sold_at ? $tx->sold_at->format('d/m/Y') : ($tx->contract_signed_at ? $tx->contract_signed_at->format('d/m/Y') : $tx->created_at->format('d/m/Y')) }}
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            @can('transactions.view', $tx)
                                                <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-secondary" title="Détails de la transaction">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            @endcan
                                            @can('transactions.edit', $tx)
                                                <a href="{{ route('transactions.edit', $tx) }}" class="btn btn-sm btn-outline-warning" title="Modifier la transaction">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- System Footer --}}
    <div class="card mt-4 border-0" style="background:transparent;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 text-muted small px-2">
            <div>
                Fiche créée par <strong>{{ $client->creator->name ?? 'Système' }}</strong> le {{ $client->created_at->format('d/m/Y à H:i') }}
                @if($client->updated_at && $client->updated_at != $client->created_at)
                    — Dernière modification le {{ $client->updated_at->format('d/m/Y à H:i') }}
                @endif
            </div>

            @can('clients.delete')
                <form action="{{ route('clients.destroy', $client) }}" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce client ? Cette action est irréversible.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">
                        <i class="bi bi-trash me-1"></i> Supprimer ce client
                    </button>
                </form>
            @endcan
        </div>
    </div>

</div>

@endsection
