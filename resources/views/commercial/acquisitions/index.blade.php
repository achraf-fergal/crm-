@extends('layouts.admin-pro')

@section('page-eyebrow', 'Espace Commercial')
@section('page-title', 'Validations des Demandes d’Acquisition (Achats & Réservations)')

@section('content')
<style>
    .acq-page {
        --emerald: #1F4739;
        --emerald-light: #EAF3EC;
        --gold: #D97706;
        --gold-light: #FEF3C7;
        --blue: #2563EB;
        --blue-light: #DBEAFE;
        --purple: #7C3AED;
        --purple-light: #EDE9FE;
        --red: #DC2626;
        --red-light: #FEE2E2;
        --surface: #FFFFFF;
        --line: #E2E8F0;
        --text: #1E293B;
        --text-muted: #64748B;
    }
    .stat-badge-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }
    .nav-tabs-custom {
        border-bottom: 2px solid var(--line);
        gap: 8px;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        color: var(--text-muted);
        font-weight: 600;
        padding: 10px 18px;
        border-radius: 8px 8px 0 0;
        position: relative;
        transition: all 0.2s;
    }
    .nav-tabs-custom .nav-link:hover {
        color: var(--emerald);
        background: #F8FAFC;
    }
    .nav-tabs-custom .nav-link.active {
        color: var(--emerald);
        background: transparent;
        border-bottom: 3px solid var(--emerald);
    }
    .card-filter {
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--surface);
    }
    .table-acq th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
        font-weight: 700;
        background: #F8FAFC;
        border-bottom: 1px solid var(--line);
        padding: 12px 14px;
    }
    .table-acq td {
        padding: 14px;
        vertical-align: middle;
        border-bottom: 1px solid var(--line);
    }
    .badge-purchase {
        background-color: var(--blue-light);
        color: var(--blue);
        border: 1px solid #BFDBFE;
        font-weight: 600;
    }
    .badge-reservation {
        background-color: var(--purple-light);
        color: var(--purple);
        border: 1px solid #DDD6FE;
        font-weight: 600;
    }
    .btn-approve {
        background-color: #059669;
        color: #FFFFFF;
        font-weight: 600;
        border: none;
        transition: all 0.2s;
    }
    .btn-approve:hover {
        background-color: #047857;
        color: #FFFFFF;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
    }
    .btn-reject {
        background-color: #EF4444;
        color: #FFFFFF;
        font-weight: 600;
        border: none;
        transition: all 0.2s;
    }
    .btn-reject:hover {
        background-color: #DC2626;
        color: #FFFFFF;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
    }
</style>

<div class="container-fluid py-4 acq-page">

    {{-- Alertes de session --}}
    @if(!empty($missingInquiryIdColumn))
        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="ri-alert-line fs-5 text-warning"></i>
            <div>
                <strong>Configuration requise :</strong> La colonne <code>transactions.inquiry_id</code> n'a pas encore été appliquée dans la base de données.
                L'isolation stricte des transactions est active, mais la liaison directe des contrats requiert l'exécution de la migration.
            </div>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="ri-checkbox-circle-fill fs-5 text-success"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="ri-error-warning-fill fs-5 text-danger"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- En-tête de la page --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1 fw-bold text-dark">
                <i class="ri-shield-check-line text-success me-2"></i>Validations Commerciales — Achats & Réservations
            </h4>
            <p class="text-muted mb-0 small">
                Donnez votre accord commercial (<strong> Approuver</strong> ou <strong>  Refuser</strong>) pour activer la génération des projets de contrat pour les clients.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ri-list-check me-1"></i>Toutes les demandes portail
            </a>
            <a href="{{ route('transactions.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="ri-exchange-dollar-line me-1"></i>Transactions CRM
            </a>
        </div>
    </div>

    {{-- Cartes KPI / Statistiques --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-badge-icon" style="background:#FEF3C7; color:#D97706;">
                        <i class="ri-time-line"></i>
                    </span>
                    <div>
                        <div class="text-muted small fw-semibold">En attente d'accord</div>
                        <div class="fs-4 fw-bold text-dark">{{ $pendingCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-badge-icon" style="background:#DBEAFE; color:#2563EB;">
                        <i class="ri-shopping-cart-2-line"></i>
                    </span>
                    <div>
                        <div class="text-muted small fw-semibold">Demandes d'achat</div>
                        <div class="fs-4 fw-bold text-dark">{{ $purchaseTotalCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-badge-icon" style="background:#EDE9FE; color:#7C3AED;">
                        <i class="ri-bookmark-3-line"></i>
                    </span>
                    <div>
                        <div class="text-muted small fw-semibold">Réservations</div>
                        <div class="fs-4 fw-bold text-dark">{{ $reservationTotalCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-badge-icon" style="background:#D1FAE5; color:#059669;">
                        <i class="ri-checkbox-circle-line"></i>
                    </span>
                    <div>
                        <div class="text-muted small fw-semibold">Validées </div>
                        <div class="fs-4 fw-bold text-dark">{{ $approvedCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-badge-icon" style="background:#FEE2E2; color:#DC2626;">
                        <i class="ri-close-circle-line"></i>
                    </span>
                    <div>
                        <div class="text-muted small fw-semibold">Refusées </div>
                        <div class="fs-4 fw-bold text-dark">{{ $rejectedCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Onglets de filtrage par état --}}
    <ul class="nav nav-tabs-custom mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('commercial.acquisitions.index', ['tab' => 'pending', 'type' => $type, 'search' => $search]) }}">
                <i class="ri-hourglass-2-line me-1"></i>En attente de validation
                <span class="badge bg-warning text-dark ms-1 rounded-pill">{{ $pendingCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'approved' ? 'active' : '' }}" href="{{ route('commercial.acquisitions.index', ['tab' => 'approved', 'type' => $type, 'search' => $search]) }}">
                <i class="ri-check-double-line me-1"></i>Validées / Approuvées
                <span class="badge bg-success ms-1 rounded-pill">{{ $approvedCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'rejected' ? 'active' : '' }}" href="{{ route('commercial.acquisitions.index', ['tab' => 'rejected', 'type' => $type, 'search' => $search]) }}">
                <i class="ri-close-circle-line me-1"></i>Refusées / Rejetées
                <span class="badge bg-danger ms-1 rounded-pill">{{ $rejectedCount }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('commercial.acquisitions.index', ['tab' => 'all', 'type' => $type, 'search' => $search]) }}">
                <i class="ri-archive-line me-1"></i>Toutes les demandes
                <span class="badge bg-secondary ms-1 rounded-pill">{{ $totalCount }}</span>
            </a>
        </li>
    </ul>

    {{-- Barre de filtres et recherche --}}
    <div class="card card-filter p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('commercial.acquisitions.index') }}" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ri-search-line"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="Rechercher par client, tél, email, réf bien (I1A02)...">
                </div>
            </div>

            <div class="col-md-4">
                <select name="type" class="form-select">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Tous les types d'opération</option>
                    <option value="purchase" {{ $type === 'purchase' ? 'selected' : '' }}>Demande d'achat (Acheter)</option>
                    <option value="reservation" {{ $type === 'reservation' ? 'selected' : '' }}>Demande de réservation (Réserver)</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="ri-filter-3-line me-1"></i>Filtrer
                </button>
                @if($search || $type !== 'all')
                    <a href="{{ route('commercial.acquisitions.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary" title="Réinitialiser">
                        <i class="ri-refresh-line"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tableau des demandes --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-acq align-middle mb-0">
                <thead>
                    <tr>
                        <th>Réf. Demande & Date</th>
                        <th>Type d'opération</th>
                        <th>Client / Demandeur</th>
                        <th>Bien Immobilier</th>
                        <th>Financement & Budget</th>
                        <th>Statut Commercial</th>
                        <th class="text-end">Actions / Décision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inquiry)
                        @php
                            $details = $inquiry->details ?? [];
                            $customer = $details['customer'] ?? $details['requester'] ?? [];
                            $client = $inquiry->client;
                            $property = $inquiry->property;
                            $validation = $details['commercial_validation'] ?? [];
                            $valStatus = $validation['status'] ?? null;
                            $hasExactLinkedTx = $inquiry->eligible_transaction && (int) $inquiry->eligible_transaction->inquiry_id === (int) $inquiry->id;
                            $isApproved = ($valStatus === 'approved') || $hasExactLinkedTx;
                            $isRejected = ($valStatus === 'rejected') || ($inquiry->status === 'cancelled');
                            $isPending = ! $isApproved && ! $isRejected;
                        @endphp
                        <tr>
                            {{-- Réf & Date --}}
                            <td>
                                <div class="fw-bold text-dark font-monospace">{{ $inquiry->reference }}</div>
                                <div class="text-muted small">
                                    <i class="ri-calendar-line me-1"></i>{{ $inquiry->created_at->format('d/m/Y H:i') }}
                                </div>
                                <div class="text-muted small" style="font-size:0.75rem;">
                                    Il y a {{ $inquiry->created_at->diffForHumans() }}
                                </div>
                            </td>

                            {{-- Type d'opération --}}
                            <td>
                                @if($inquiry->inquiry_type === 'purchase')
                                    <span class="badge badge-purchase px-2 py-1">
                                        <i class="ri-shopping-cart-2-line me-1"></i>Achat direct
                                    </span>
                                @else
                                    <span class="badge badge-reservation px-2 py-1">
                                        <i class="ri-bookmark-3-line me-1"></i>Réservation
                                    </span>
                                @endif
                                @if(data_get($details, 'source') === 'Maquette')
                                    <div class="text-muted small mt-1" style="font-size:0.72rem;">
                                        <i class="ri-box-3-line me-1 text-primary"></i>Source Maquette 3D
                                    </div>
                                @endif
                            </td>

                            {{-- Client --}}
                            <td>
                                <div class="fw-semibold text-dark">
                                    {{ $customer['first_name'] ?? $client?->first_name ?? '—' }} {{ $customer['last_name'] ?? $client?->last_name ?? '' }}
                                </div>
                                <div class="small text-muted">
                                    <i class="ri-phone-line me-1"></i>{{ $customer['phone'] ?? $client?->phone ?? '—' }}
                                </div>
                                <div class="small text-muted" style="font-size:0.78rem;">
                                    <i class="ri-mail-line me-1"></i>{{ $customer['email'] ?? $client?->email ?? '—' }}
                                </div>
                                @if(!empty($customer['city']) || !empty($client?->city))
                                    <div class="small text-muted" style="font-size:0.75rem;">
                                        <i class="ri-map-pin-line me-1"></i>{{ $customer['city'] ?? $client?->city }}
                                    </div>
                                @endif
                            </td>

                            {{-- Bien immobilier --}}
                            <td>
                                @if($property)
                                    <div class="fw-bold text-primary">{{ $property->reference }}</div>
                                    <div class="small text-dark">{{ $property->title }}</div>
                                    <div class="small text-muted" style="font-size:0.75rem;">
                                        {{ $property->phase?->project?->label ?? $property->phase?->project?->name ?? '—' }}
                                    </div>
                                    <div class="fw-semibold text-dark mt-1" style="font-size:0.85rem;">
                                        {{ number_format((float) $property->price, 2, ',', ' ') }} MAD
                                    </div>
                                @else
                                    <span class="text-muted">Bien non spécifié</span>
                                @endif
                            </td>

                            {{-- Financement & Budget --}}
                            <td>
                                @php
                                    $financing = $details['financing'] ?? [];
                                    $mode = $financing['mode'] ?? 'Non spécifié';
                                    $budget = $financing['estimated_budget'] ?? $client?->budget;
                                @endphp
                                <div class="small text-dark">
                                    <span class="fw-semibold">Mode :</span> 
                                    @switch($mode)
                                        @case('cash') Comptant / Fonds propres @break
                                        @case('bank_credit') Crédit bancaire @break
                                        @case('mixed') Mixte @break
                                        @default {{ $mode }}
                                    @endswitch
                                </div>
                                @if($budget)
                                    <div class="small text-muted">
                                        <span class="fw-semibold">Budget :</span> {{ number_format((float) $budget, 0, ',', ' ') }} MAD
                                    </div>
                                @endif
                                @if(!empty($financing['status']))
                                    <div class="small text-muted" style="font-size:0.75rem;">
                                        État : {{ $financing['status'] }}
                                    </div>
                                @endif
                            </td>

                            {{-- Statut Commercial & Décision --}}
                            <td>
                                @if($isApproved)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="ri-checkbox-circle-line me-1"></i>Validée 
                                    </span>
                                    @if($inquiry->eligible_transaction)
                                        <div class="mt-1">
                                            <a href="{{ route('transactions.show', $inquiry->eligible_transaction) }}" class="badge bg-light text-primary border font-monospace text-decoration-none">
                                                <i class="ri-exchange-dollar-line me-1"></i>{{ $inquiry->eligible_transaction->reference }}
                                            </a>
                                        </div>
                                    @endif
                                    @if(!empty($validation['validated_by_name']))
                                        <div class="text-muted small mt-1" style="font-size:0.72rem;">
                                            Par {{ $validation['validated_by_name'] }}
                                        </div>
                                    @endif
                                @elseif($isRejected)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                        <i class="ri-close-circle-line me-1"></i>Refusée 
                                    </span>
                                    @if(!empty($validation['reason']) || !empty($inquiry->cancellation_reason))
                                        <div class="text-muted small mt-1" style="font-size:0.75rem;" title="{{ $validation['reason'] ?? $inquiry->cancellation_reason }}">
                                            Motif : {{ Str::limit($validation['reason'] ?? $inquiry->cancellation_reason, 25) }}
                                        </div>
                                    @endif
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                        <i class="ri-time-line me-1"></i>En attente de décision
                                    </span>
                                @endif
                            </td>

                            {{-- Actions / Décision --}}
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    {{-- Si en attente de décision, afficher les boutons Valider / Refuser --}}
                                    @if($isPending)
                                        <button type="button" class="btn btn-sm btn-approve" data-bs-toggle="modal" data-bs-target="#modalApprove{{ $inquiry->id }}" title="Donner l'accord commercial ">
                                            <i class="ri-check-line me-1"></i>Approuver 
                                        </button>

                                        <button type="button" class="btn btn-sm btn-reject" data-bs-toggle="modal" data-bs-target="#modalReject{{ $inquiry->id }}" title="Refuser la demande ">
                                            <i class="ri-close-line me-1"></i>Refuser
                                        </button>
                                    @endif

                                    {{-- Téléchargement du projet de contrat si validé --}}
                                    @if($isApproved && $inquiry->eligible_transaction)
                                        <a href="{{ route('dashboard.my-properties.contract-draft', $inquiry->eligible_transaction) }}" class="btn btn-sm btn-outline-success" target="_blank" title="Télécharger le projet de contrat (PDF)">
                                            <i class="ri-file-pdf-line me-1"></i>PDF Contrat
                                        </a>
                                    @endif

                                    {{-- Voir détails complets --}}
                                    <a href="{{ route('inquiries.show', $inquiry) }}" class="btn btn-sm btn-outline-secondary" title="Consulter la fiche détaillée">
                                        <i class="ri-eye-line"></i>
                                    </a>
                                </div>

                                {{-- MODAL APPROBATION  --}}
                                @if($isPending)
                                    <div class="modal fade text-start" id="modalApprove{{ $inquiry->id }}" tabindex="-1" aria-labelledby="modalApproveLabel{{ $inquiry->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <form action="{{ route('commercial.acquisitions.approve', $inquiry) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title fs-6 fw-bold" id="modalApproveLabel{{ $inquiry->id }}">
                                                            <i class="ri-checkbox-circle-line me-1"></i>Validation Commerciale  — {{ $inquiry->reference }}
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="alert alert-info border-0 d-flex gap-2 p-2 mb-3 small">
                                                            <i class="ri-information-line fs-5"></i>
                                                            <div>
                                                                En confirmant votre accord commercial, une <strong>Transaction</strong> officielle sera créée et le client pourra immédiatement télécharger son <strong>Projet de contrat</strong> sur son tableau de bord.
                                                            </div>
                                                        </div>

                                                        <div class="mb-3 bg-light p-3 rounded border">
                                                            <div class="row g-2 small">
                                                                <div class="col-6"><strong>Client :</strong> {{ $customer['first_name'] ?? $client?->first_name ?? '' }} {{ $customer['last_name'] ?? $client?->last_name ?? '' }}</div>
                                                                <div class="col-6"><strong>Téléphone :</strong> {{ $customer['phone'] ?? $client?->phone ?? '—' }}</div>
                                                                <div class="col-6"><strong>Bien :</strong> {{ $property?->reference }} ({{ $property?->title }})</div>
                                                                <div class="col-6"><strong>Type :</strong> {{ $inquiry->inquiry_type === 'purchase' ? 'Achat direct' : 'Réservation' }}</div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label small fw-semibold">Prix de vente convenu (MAD)</label>
                                                                <input type="number" step="0.01" name="sale_price" class="form-control" value="{{ $property?->price ?? '' }}" required>
                                                                <div class="form-text small">Prix convenu pour le contrat.</div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label small fw-semibold">Montant réservation (MAD)</label>
                                                                <input type="number" step="0.01" name="reservation_amount" class="form-control" value="{{ data_get($details, 'reservation.amount') ?? '' }}" placeholder="Optionnel">
                                                                <div class="form-text small">Acompte / avance convenue.</div>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Statut initial de la transaction</label>
                                                            <select name="transaction_status" class="form-select">
                                                                @if($inquiry->inquiry_type === 'reservation')
                                                                    <option value="reservation" selected>Réservation (Statut: reservation)</option>
                                                                    <option value="contrat_signe">Contrat d'acquisition direct (Statut: contrat_signe)</option>
                                                                    <option value="vendu">Vente définitive (Statut: Vendu)</option>
                                                                @else
                                                                    <option value="vendu" selected>Vente définitive (Statut: Vendu)</option>
                                                                    <option value="reservation">Réservation préalable / Accord (Statut: reservation)</option>
                                                                    <option value="contrat_signe">Contrat d'acquisition direct (Statut: contrat_signe)</option>
                                                                @endif
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Notes / Instructions commerciales (Optionnel)</label>
                                                            <textarea name="notes" rows="2" class="form-control" placeholder="Observations pour le dossier commercial..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light p-3">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                                                        <button type="submit" class="btn btn-success fw-bold">
                                                            <i class="ri-check-line me-1"></i>Confirmer l'accord 
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- MODAL REFUS --}}
                                    <div class="modal fade text-start" id="modalReject{{ $inquiry->id }}" tabindex="-1" aria-labelledby="modalRejectLabel{{ $inquiry->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <form action="{{ route('commercial.acquisitions.reject', $inquiry) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title fs-6 fw-bold" id="modalRejectLabel{{ $inquiry->id }}">
                                                            <i class="ri-close-circle-line me-1"></i>Refuser la demande  — {{ $inquiry->reference }}
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="alert alert-warning border-0 d-flex gap-2 p-2 mb-3 small">
                                                            <i class="ri-alert-line fs-5"></i>
                                                            <div>
                                                                Vous êtes sur le point de refuser cette demande d'acquisition. Le statut de la demande passera à <strong>Annulée</strong> et le motif sera archivé.
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Motif du refus commercial <span class="text-danger">*</span></label>
                                                            <select class="form-select mb-2" onchange="document.getElementById('reason{{ $inquiry->id }}').value = this.value">
                                                                <option value="">Sélectionnez un motif standard...</option>
                                                                <option value="Capacité de financement insuffisante">Capacité de financement insuffisante</option>
                                                                <option value="Bien non disponible / Déjà sous compromis">Bien non disponible / Déjà sous compromis</option>
                                                                <option value="Désistement du client">Désistement du client</option>
                                                                <option value="Dossier incomplet / Coordonnées injoignables">Dossier incomplet / Coordonnées injoignables</option>
                                                                <option value="Autre motif">Autre motif</option>
                                                            </select>
                                                            <textarea id="reason{{ $inquiry->id }}" name="rejection_reason" rows="3" class="form-control" placeholder="Précisez le motif du refus..." required></textarea>
                                                        </div>

                                                        <div class="form-check p-2 bg-light rounded border">
                                                            <input class="form-check-input ms-1 me-2" type="checkbox" name="release_property" value="1" id="releaseProperty{{ $inquiry->id }}" checked>
                                                            <label class="form-check-label small" for="releaseProperty{{ $inquiry->id }}">
                                                                <strong>Remettre le bien en vente (Statut Disponible)</strong> et synchroniser automatiquement avec la maquette 3D.
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light p-3">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                                                        <button type="submit" class="btn btn-danger fw-bold">
                                                            <i class="ri-close-line me-1"></i>Confirmer le refus 
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ri-inbox-line fs-1 d-block mb-2 text-secondary"></i>
                                <strong>Aucune demande d'acquisition trouvée</strong>
                                <p class="small mb-0">Il n'y a pas de demande correspondant aux critères sélectionnés.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($inquiries->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Affichage de {{ $inquiries->firstItem() }} à {{ $inquiries->lastItem() }} sur {{ $inquiries->total() }} demandes
                    </div>
                    <div>
                        {{ $inquiries->links() }}
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
