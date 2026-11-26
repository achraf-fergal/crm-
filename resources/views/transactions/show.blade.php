@extends('layouts.admin-pro')

@section('page-eyebrow', 'Transactions')
@section('page-title', 'Détails de la transaction : ' . $transaction->reference)

@section('content')

<style>
    .tx-show-page {
        --emerald: #1F4739;
        --emerald-dark: #153429;
        --emerald-light: #E8F0EC;
        --gold: #C9A227;
        --gold-light: #FBF5E6;
        --porcelain: #F8F9F8;
        --surface: #FFFFFF;
        --line: #E5E9E6;
        --text: #1C2420;
        --text-muted: #66726B;
    }

    .tx-show-page .btn-back {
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
    .tx-show-page .btn-back:hover {
        color: var(--emerald);
        border-color: var(--emerald);
        background: var(--emerald-light);
    }

    .tx-show-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        margin-bottom: 20px;
        overflow: hidden;
    }
    .tx-show-card-header {
        background: #fff;
        border-bottom: 1px solid var(--line);
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .tx-show-card-title {
        margin: 0;
        font-size: .95rem;
        font-weight: 700;
        color: var(--emerald);
        display: flex;
        align-items: center;
        gap: 8px;
        text-transform: uppercase;
        letter-spacing: .03em;
    }
    .tx-show-card-title i {
        color: var(--gold);
        font-size: 1.1rem;
    }
    .tx-show-card-body {
        padding: 20px;
    }

    .field-label {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    .field-value {
        background: var(--porcelain);
        border: 1px solid var(--line);
        border-radius: 8px;
        padding: 9px 12px;
        font-size: .90rem;
        color: var(--text);
        min-height: 40px;
        display: flex;
        align-items: center;
    }
    .field-value.multiline {
        min-height: 70px;
        align-items: flex-start;
        white-space: pre-wrap;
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
    }
    .tx-badge-prospect { background: #F3F4F6; color: #4B5563; }
    .tx-badge-negociation { background: #E0E7FF; color: #3730A3; }
    .tx-badge-reservation { background: #FEF3C7; color: #92400E; }
    .tx-badge-contrat_signe { background: #DBEAFE; color: #1E40AF; }
    .tx-badge-paiement { background: #E0F2FE; color: #0369A1; }
    .tx-badge-vendu { background: #D1FAE5; color: #065F46; }
    .tx-badge-annule { background: #FEE2E2; color: #991B1B; }

    .btn-edit-tx {
        background: var(--gold);
        color: var(--emerald-dark);
        font-weight: 700;
        border-radius: 8px;
        padding: 8px 18px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .86rem;
    }
    .btn-edit-tx:hover {
        background: #d8b233;
        color: var(--emerald-dark);
    }
</style>

<div class="container-fluid tx-show-page px-0">

    {{-- Top bar --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <a href="{{ route('transactions.index') }}" class="btn-back">
                <i class="bi bi-arrow-left"></i>
                Retour à la liste des transactions
            </a>
        </div>
        <div class="d-flex gap-2">
            @can('transactions.edit', $transaction)
                <a href="{{ route('transactions.edit', $transaction) }}" class="btn-edit-tx">
                    <i class="bi bi-pencil-square"></i>
                    Modifier la transaction
                </a>
            @endcan
        </div>
    </div>

    @php
        $prop = $transaction->property;
        $client = $transaction->client;
        $statusLabels = [
            'prospect' => ['label' => 'Prospect', 'class' => 'tx-badge-prospect'],
            'negociation' => ['label' => 'Négociation', 'class' => 'tx-badge-negociation'],
            'reservation' => ['label' => 'Réservation', 'class' => 'tx-badge-reservation'],
            'contrat_signe' => ['label' => 'Contrat signé', 'class' => 'tx-badge-contrat_signe'],
            'paiement' => ['label' => 'Paiement', 'class' => 'tx-badge-paiement'],
            'vendu' => ['label' => 'Vendu', 'class' => 'tx-badge-vendu'],
            'annule' => ['label' => 'Annulé', 'class' => 'tx-badge-annule'],
        ];
        $st = $statusLabels[$transaction->status] ?? ['label' => ucfirst($transaction->status), 'class' => 'tx-badge-prospect'];
    @endphp

    <div class="row g-3">

        {{-- A. INFORMATIONS GÉNÉRALES --}}
        <div class="col-lg-6">
            <div class="tx-show-card h-100">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-file-earmark-text"></i>
                        A. Informations Générales
                    </h6>
                    <span class="tx-badge {{ $st['class'] }}">{{ $st['label'] }}</span>
                </div>
                <div class="tx-show-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="field-label">Référence Transaction</div>
                            <div class="field-value font-monospace fw-bold" style="color:var(--emerald);">
                                {{ $transaction->reference }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Statut Commercial</div>
                            <div class="field-value">
                                <span class="tx-badge {{ $st['class'] }}">{{ $st['label'] }}</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Date de Création</div>
                            <div class="field-value text-muted small">
                                <i class="bi bi-clock me-1"></i>
                                {{ $transaction->created_at->format('d/m/Y à H:i') }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Dernière Modification</div>
                            <div class="field-value text-muted small">
                                <i class="bi bi-arrow-repeat me-1"></i>
                                {{ $transaction->updated_at->format('d/m/Y à H:i') }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Commercial Responsable</div>
                            <div class="field-value fw-semibold">
                                <i class="bi bi-person-badge text-warning me-2"></i>
                                {{ $transaction->user->name ?? 'Non assigné' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Créé Par</div>
                            <div class="field-value text-muted small">
                                <i class="bi bi-person-check me-2"></i>
                                {{ $transaction->creator->name ?? 'Système' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- B. CLIENT ASSOCIÉ --}}
        <div class="col-lg-6">
            <div class="tx-show-card h-100">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-person"></i>
                        B. Client / Acquéreur
                    </h6>
                    @if($client)
                        @can('view', $client)
                            <a href="{{ route('clients.show', $client) }}" class="small fw-semibold text-decoration-none" style="color:var(--emerald);">
                                Voir la fiche client <i class="bi bi-arrow-right"></i>
                            </a>
                        @endcan
                    @endif
                </div>
                <div class="tx-show-card-body">
                    @if($client)
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="field-label">Nom Complet</div>
                                <div class="field-value fw-bold">
                                    @can('view', $client)
                                        <a href="{{ route('clients.show', $client) }}" class="text-decoration-none" style="color:var(--emerald);">
                                            {{ $client->full_name }}
                                        </a>
                                    @else
                                        {{ $client->full_name }}
                                    @endcan
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="field-label">Statut Client</div>
                                <div class="field-value">
                                    @if($client->status === 'prospect')
                                        <span class="badge bg-warning text-dark">Prospect</span>
                                    @else
                                        <span class="badge bg-success">Client</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="field-label">Téléphone</div>
                                <div class="field-value">
                                    @if($client->phone)
                                        <a href="tel:{{ $client->phone }}" class="text-decoration-none text-success fw-semibold">
                                            <i class="bi bi-telephone me-1"></i> {{ $client->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="field-label">Adresse E-mail</div>
                                <div class="field-value">
                                    @if($client->email)
                                        <a href="mailto:{{ $client->email }}" class="text-decoration-none text-truncate">
                                            <i class="bi bi-envelope me-1"></i> {{ $client->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 text-center text-muted">
                            <i class="bi bi-person-x fs-3 d-block mb-1"></i>
                            Client indisponible ou dissocié.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- C. BIEN IMMOBILIER --}}
        <div class="col-12">
            <div class="tx-show-card">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-building"></i>
                        C. Bien Immobilier Associé
                    </h6>
                    @if($prop)
                        @can('view', $prop)
                            <a href="{{ route('properties.show', $prop) }}" class="small fw-semibold text-decoration-none" style="color:var(--emerald);">
                                Voir la fiche du bien <i class="bi bi-arrow-right"></i>
                            </a>
                        @endcan
                    @endif
                </div>
                <div class="tx-show-card-body">
                    @if($prop)
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="field-label">Référence du Bien</div>
                                <div class="field-value font-monospace fw-bold">
                                    @can('view', $prop)
                                        <a href="{{ route('properties.show', $prop) }}" class="text-decoration-none" style="color:var(--emerald);" title="Accéder à la fiche du bien">
                                            {{ $prop->reference }}
                                        </a>
                                    @else
                                        {{ $prop->reference }}
                                    @endcan
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Projet / Programme</div>
                                <div class="field-value fw-semibold">
                                    {{ $prop->phase?->project?->label ?? '—' }}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Phase / Tranche</div>
                                <div class="field-value">
                                    {{ $prop->phase?->name ?? '—' }}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Statut Actuel du Bien</div>
                                <div class="field-value">
                                    @if($prop->propertyStatus)
                                        <span class="badge" style="background-color:{{ $prop->propertyStatus->color ?? '#6B7280' }}; color:#fff;">
                                            {{ $prop->propertyStatus->name }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="field-label">Type Architectural / Pièces</div>
                                <div class="field-value">
                                    {{ $prop->architectural_type ?: ($prop->propertyType?->name ?? '—') }}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Surface Totale / Habitable</div>
                                <div class="field-value">
                                    {{ $prop->surface ? $prop->surface . ' m²' : '—' }}
                                    @if($prop->surface_habitable)
                                        <small class="text-muted ms-1">(Hab. {{ $prop->surface_habitable }} m²)</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Prix Catalogue (Bien)</div>
                                <div class="field-value text-muted">
                                    {{ $prop->price ? number_format($prop->price, 2, ',', ' ') . ' DH' : '—' }}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="field-label">Référence Maquette 3D</div>
                                <div class="field-value font-monospace">
                                    @if($prop->maquette_reference)
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-box me-1"></i>{{ $prop->maquette_reference }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 text-center text-muted">
                            <i class="bi bi-house-slash fs-3 d-block mb-1"></i>
                            Bien indisponible ou dissocié.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- D. INFORMATIONS FINANCIÈRES --}}
        <div class="col-lg-6">
            <div class="tx-show-card h-100">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-cash-stack"></i>
                        D. Informations Financières & Dates
                    </h6>
                </div>
                <div class="tx-show-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="field-label">Prix de Vente Convenu</div>
                            <div class="field-value fw-bold fs-6 text-success">
                                {{ number_format($transaction->sale_price, 2, ',', ' ') }} DH
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Montant de Réservation</div>
                            <div class="field-value">
                                @if($transaction->reservation_amount > 0)
                                    <span class="text-warning fw-bold">{{ number_format($transaction->reservation_amount, 2, ',', ' ') }} DH</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Mode de Paiement</div>
                            <div class="field-value">
                                @if($transaction->paymentMethod)
                                    <span class="badge" style="background-color:{{ $transaction->paymentMethod->color ?? '#6B7280' }}; color:#fff;">
                                        {{ $transaction->paymentMethod->name }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Signature Contrat (Sous seing privé)</div>
                            <div class="field-value">
                                <i class="bi bi-pen me-2 text-muted"></i>
                                {{ $transaction->contract_signed_at ? $transaction->contract_signed_at->format('d/m/Y') : 'Non renseignée' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Paiement Complet / Déblocage</div>
                            <div class="field-value">
                                <i class="bi bi-check2-circle me-2 text-muted"></i>
                                {{ $transaction->payment_completed_at ? $transaction->payment_completed_at->format('d/m/Y') : 'Non renseignée' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Date Vente Finale / Acte</div>
                            <div class="field-value">
                                <i class="bi bi-calendar-check me-2 text-success"></i>
                                {{ $transaction->sold_at ? $transaction->sold_at->format('d/m/Y') : 'Non renseignée' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- E. SUIVI COMMERCIAL & NOTES --}}
        <div class="col-lg-6">
            <div class="tx-show-card h-100">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-chat-left-text"></i>
                        E. Suivi Commercial & Remarques
                    </h6>
                </div>
                <div class="tx-show-card-body">
                    <div class="row g-3">
                        @if($transaction->appointment)
                        <div class="col-12">
                            <div class="field-label">Rendez-vous Associé</div>
                            <div class="field-value">
                                <i class="bi bi-calendar-event me-2 text-primary"></i>
                                @can('appointments.view')
                                    <a href="{{ route('appointments.show', $transaction->appointment) }}" class="text-decoration-none fw-semibold" style="color:var(--emerald);">
                                        {{ $transaction->appointment->reference }}
                                    </a>
                                @else
                                    <span class="font-monospace">{{ $transaction->appointment->reference }}</span>
                                @endcan
                                <span class="ms-2 text-muted small">
                                    ({{ $transaction->appointment->appointment_date ? $transaction->appointment->appointment_date->format('d/m/Y') : '' }})
                                </span>
                            </div>
                        </div>
                        @endif

                        <div class="col-12">
                            <div class="field-label">Notes de la Transaction</div>
                            <div class="field-value multiline">
                                {{ $transaction->notes ?: 'Aucune remarque renseignée pour cette transaction.' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Notes Internes Section --}}
        <div class="col-12">
            <div class="tx-show-card">
                <div class="tx-show-card-header">
                    <h6 class="tx-show-card-title">
                        <i class="bi bi-sticky"></i>
                        Historique & Notes Internes
                    </h6>
                </div>
                <div class="tx-show-card-body">
                    @include('components.notes-section', ['noteable' => $transaction, 'type' => 'transaction'])
                </div>
            </div>
        </div>

    </div>

</div>

@endsection
