@php
    $isEditing = isset($transaction) && $transaction->exists;
    $currentStatus = old('status', $transaction->status ?? 'negociation');

    $reservationStatuses = [
        'reservation',
        'contrat_signe',
        'paiement',
        'vendu',
    ];

    $isReservation = in_array($currentStatus, $reservationStatuses, true);

    $oldProjectId = old('project_id', $selectedProjectId ?? '');
    $oldPhaseId = old('phase_id', $selectedPhaseId ?? '');
    $oldPropertyId = old('property_id', $selectedPropertyId ?? $transaction->property_id ?? '');
    $selectedClient = old('client_id', $transaction->client_id ?? '');
    $currency = setting('currency', 'MAD');
@endphp

<div class="transaction-workflow-container">

    {{-- En-tête Dossier Existant (Modification) --}}
    @if($isEditing)
        <div class="transaction-edit-banner mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge-sub-title">Dossier Transaction</span>
                    <h4 class="mb-0 text-emerald fw-bold">{{ $transaction->reference }}</h4>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="status-pill status-{{ $transaction->status }}">
                        {{ ucfirst(str_replace('_', ' ', $transaction->status)) }}
                    </span>
                    <span class="text-muted small">Créé le {{ $transaction->created_at->format('d/m/Y') }}</span>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION 01 : TYPE D'OPÉRATION / STATUT --}}
    <section class="tx-card-section mb-4">
        <div class="tx-section-header">
            <div class="tx-step-circle">01</div>
            <div>
                <h5 class="tx-section-title">Type d'opération & Statut</h5>
                <p class="tx-section-subtitle">Définissez la nature de l'opération ou ajustez l'étape du dossier</p>
            </div>
        </div>

        @if(!$isEditing)
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="operation-mode-card {{ in_array($currentStatus, ['negociation', 'prospect'], true) ? 'active' : '' }}"
                         data-target-status="negociation">
                        <div class="op-icon"><i class="bi bi-chat-left-dots"></i></div>
                        <div class="op-body">
                            <h6>Dossier d'achat / Négociation</h6>
                            <p class="text-muted small mb-0">Enregistrer une démarche commerciale ou une offre d'achat en cours.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="operation-mode-card {{ $currentStatus === 'reservation' ? 'active' : '' }}"
                         data-target-status="reservation">
                        <div class="op-icon"><i class="bi bi-bookmark-check"></i></div>
                        <div class="op-body">
                            <h6>Réservation formelle</h6>
                            <p class="text-muted small mb-0">Bloquer le bien avec versement d'un acompte ou accord de réservation.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    Statut de la transaction <span class="text-danger">*</span>
                </label>
                <select name="status" id="transaction_status" class="form-select @error('status') is-invalid @enderror" required>
                    @foreach([
                        'prospect' => 'Prospect',
                        'negociation' => 'Négociation',
                        'reservation' => 'Réservation',
                        'contrat_signe' => 'Contrat signé',
                        'paiement' => 'Paiement',
                        'vendu' => 'Vendu',
                        'annule' => 'Annulé',
                    ] as $val => $lbl)
                        <option value="{{ $val }}" {{ $currentStatus === $val ? 'selected' : '' }}>
                            {{ $lbl }}
                        </option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <div class="small text-muted p-2 rounded bg-light border">
                    <i class="bi bi-info-circle text-emerald me-1"></i>
                    Les statuts <strong>Réservation</strong>, <strong>Contrat signé</strong>, <strong>Paiement</strong> et <strong>Vendu</strong> bloquent le bien contre toute autre vente simultanée.
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02 : CLIENT (ACHETEUR) --}}
    <section class="tx-card-section mb-4">
        <div class="tx-section-header">
            <div class="tx-step-circle">02</div>
            <div>
                <h5 class="tx-section-title">Informations de l'acheteur</h5>
                <p class="tx-section-subtitle">Sélectionnez le client ou prospect concerné par cette transaction</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <label class="form-label fw-semibold">
                    Client <span class="text-danger">*</span>
                </label>
                <select name="client_id" id="client_id" class="form-select @error('client_id') is-invalid @enderror" required>
                    <option value="">-- Rechercher un client ou prospect --</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}"
                                data-name="{{ $c->full_name }}"
                                data-phone="{{ $c->phone ?? '' }}"
                                data-email="{{ $c->email ?? '' }}"
                                data-city="{{ $c->city ?? '' }}"
                                data-address="{{ $c->address ?? '' }}"
                                data-status="{{ $c->status }}"
                                {{ (string)$selectedClient === (string)$c->id ? 'selected' : '' }}>
                            {{ $c->full_name }} ({{ $c->reference ?? 'REF-'.$c->id }}) - {{ $c->status === 'prospect' ? 'Prospect' : 'Client' }}
                        </option>
                    @endforeach
                </select>
                @error('client_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-lg-4 d-flex align-items-end">
                <a href="{{ route('clients.create') }}" target="_blank" class="btn btn-outline-success w-100">
                    <i class="bi bi-person-plus me-1"></i> Nouveau client
                </a>
            </div>
        </div>

        {{-- Aperçu de l'acheteur --}}
        <div id="buyer-preview-card" class="buyer-preview-box mt-3 d-none">
            <div class="d-flex align-items-center gap-3">
                <div class="buyer-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="mb-0 fw-bold" id="buyer-card-name">—</h6>
                        <span class="badge" id="buyer-card-status">Client</span>
                    </div>
                    <div class="buyer-meta-row mt-1">
                        <span id="buyer-card-phone"><i class="bi bi-telephone me-1"></i>—</span>
                        <span id="buyer-card-email"><i class="bi bi-envelope me-1"></i>—</span>
                        <span id="buyer-card-city"><i class="bi bi-geo-alt me-1"></i>—</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 03 : SÉLECTION HIÉRARCHIQUE DU BIEN (PROJET → PHASE → APPARTEMENT) --}}
    <section class="tx-card-section mb-4">
        <div class="tx-section-header">
            <div class="tx-step-circle">03</div>
            <div>
                <h5 class="tx-section-title">Sélection du Bien Immobilier (Projet → Phase → Appartement)</h5>
                <p class="tx-section-subtitle">Filtrez successivement par projet assigné, puis par tranche, puis par appartement disponible</p>
            </div>
        </div>

        <div class="row g-3">
            {{-- Étape 1 : Projet --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold">
                    Projet <span class="text-danger">*</span>
                </label>
                <select name="project_id" id="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                    <option value="">-- Sélectionner un projet --</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" {{ (string)$oldProjectId === (string)$project->id ? 'selected' : '' }}>
                            {{ $project->label }} ({{ $project->reference }}) — {{ $project->city ?? 'N/A' }}
                        </option>
                    @endforeach
                </select>
                @error('project_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small text-muted">Projets auxquels vous êtes affecté.</div>
            </div>

            {{-- Étape 2 : Phase --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold">
                    Phase / Tranche <span class="text-danger">*</span>
                </label>
                <select name="phase_id" id="phase_id" class="form-select @error('phase_id') is-invalid @enderror" required disabled>
                    <option value="">-- Sélectionner d'abord un projet --</option>
                </select>
                @error('phase_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div id="phase_help_text" class="form-text small text-muted">Active après choix du projet.</div>
            </div>

            {{-- Étape 3 : Appartement --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold">
                    Appartement / Bien <span class="text-danger">*</span>
                </label>
                <select name="property_id" id="property_id" class="form-select @error('property_id') is-invalid @enderror" required disabled>
                    <option value="">-- Sélectionner d'abord une phase --</option>
                </select>
                @error('property_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div id="property_help_text" class="form-text small text-muted">Biens disponibles dans la tranche choisie.</div>
            </div>
        </div>

        {{-- FICHE TECHNIQUE COMPLÈTE & PREVIEW DE L'APPARTEMENT --}}
        <div id="apartment-preview-container" class="mt-4 d-none">
            <div class="property-spec-card">
                {{-- En-tête de la fiche bien --}}
                <div class="prop-spec-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="spec-icon-badge"><i class="bi bi-building"></i></span>
                        <div>
                            <h5 class="mb-0 fw-bold text-emerald" id="prop-preview-title">—</h5>
                            <div class="small text-muted">
                                <span>Réf CRM : <strong id="prop-preview-ref">—</strong></span>
                                <span class="mx-2">•</span>
                                <span>Réf Maquette : <strong id="prop-preview-maq-ref">—</strong></span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span id="prop-preview-type" class="badge bg-light text-dark border">Typologie</span>
                        <span id="prop-preview-status" class="badge bg-success">Disponible</span>
                        <span id="prop-preview-building" class="badge bg-secondary">Bâtiment —</span>
                    </div>
                </div>

                {{-- Grille de caractéristiques --}}
                <div class="prop-spec-body">
                    <div class="row g-3">
                        {{-- Colonne 1 : Projet & Localisation --}}
                        <div class="col-lg-4 col-md-6">
                            <div class="spec-group-box">
                                <h6 class="spec-group-title"><i class="bi bi-geo-alt me-1"></i> Projet & Emplacement</h6>
                                <div class="spec-item">
                                    <span class="label">Projet :</span>
                                    <strong class="value" id="spec-project-name">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Ville :</span>
                                    <strong class="value" id="spec-project-city">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Tranche :</span>
                                    <strong class="value" id="spec-phase-name">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Bâtiment / Immeuble :</span>
                                    <strong class="value" id="spec-building">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Étage & N° Appt :</span>
                                    <strong class="value" id="spec-floor-number">—</strong>
                                </div>
                            </div>
                        </div>

                        {{-- Colonne 2 : Architecture & Surfaces --}}
                        <div class="col-lg-4 col-md-6">
                            <div class="spec-group-box">
                                <h6 class="spec-group-title"><i class="bi bi-rulers me-1"></i> Surfaces & Architecture</h6>
                                <div class="spec-item">
                                    <span class="label">Surface Habitable :</span>
                                    <strong class="value" id="spec-surface-habitable">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Surface Terrasse :</span>
                                    <strong class="value" id="spec-surface-terrasse">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Surface Cadastrale :</span>
                                    <strong class="value" id="spec-surface-cadastrale">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Pièces / Salles de bain :</span>
                                    <strong class="value" id="spec-rooms">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Orientation & Vue :</span>
                                    <strong class="value" id="spec-orientation-view">—</strong>
                                </div>
                            </div>
                        </div>

                        {{-- Colonne 3 : Données Commerciales & Maquette --}}
                        <div class="col-lg-4 col-md-12">
                            <div class="spec-group-box">
                                <h6 class="spec-group-title"><i class="bi bi-tag me-1"></i> Commercial & Maquette</h6>
                                <div class="spec-item highlight-price">
                                    <span class="label">Prix Catalogue :</span>
                                    <strong class="value text-emerald fs-6" id="spec-price">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Connexion Maquette :</span>
                                    <strong class="value" id="spec-maquette-connection">—</strong>
                                </div>
                                <div class="spec-item">
                                    <span class="label">Identifiant Gesimo :</span>
                                    <strong class="value" id="spec-gesimo-id">—</strong>
                                </div>
                                <div class="spec-item mt-2">
                                    <span class="label">Médias 3D / Visite :</span>
                                    <div class="d-flex flex-wrap gap-1 mt-1" id="spec-media-badges">
                                        <span class="badge bg-light text-muted border">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 04 : CONDITIONS COMMERCIALES --}}
    <section class="tx-card-section mb-4">
        <div class="tx-section-header">
            <div class="tx-step-circle">04</div>
            <div>
                <h5 class="tx-section-title">Conditions Commerciales & Prix</h5>
                <p class="tx-section-subtitle">Définissez le prix négocié avec le client et le mode de règlement</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Prix catalogue du bien</label>
                <div class="input-group">
                    <input type="text" id="initial_price_display" class="form-control bg-light" readonly placeholder="—">
                    <span class="input-group-text">{{ $currency }}</span>
                </div>
                <div class="form-text small text-muted">Prix initial défini sur le bien.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">
                    Prix de vente convenu <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input type="number" step="0.01" min="0" name="sale_price" id="sale_price"
                           class="form-control @error('sale_price') is-invalid @enderror"
                           value="{{ old('sale_price', $transaction->sale_price ?? '') }}"
                           required placeholder="Ex: 1250000">
                    <span class="input-group-text">{{ $currency }}</span>
                </div>
                @error('sale_price')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text small text-muted">Montant convenu après négociation.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Différence / Négociation</label>
                <input type="text" id="discount_preview" class="form-control bg-light" readonly value="Aucune différence">
                <div class="form-text small text-muted">Écart calculé avec le prix catalogue.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Mode de règlement envisagé</label>
                <select name="payment_method_id" id="payment_method_id" class="form-select @error('payment_method_id') is-invalid @enderror">
                    <option value="">-- À déterminer --</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->id }}" {{ old('payment_method_id', $transaction->payment_method_id ?? '') == $pm->id ? 'selected' : '' }}>
                            {{ $pm->name }}
                        </option>
                    @endforeach
                </select>
                @error('payment_method_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </section>

    {{-- SECTION 05 : RÉSERVATION & DATES CONTRACTUELLES (CONDITIONNELLE) --}}
    <section id="reservation-section" class="tx-card-section mb-4 {{ $isReservation ? '' : 'd-none' }}">
        <div class="tx-section-header">
            <div class="tx-step-circle">05</div>
            <div>
                <h5 class="tx-section-title">Informations de Réservation & Contrat</h5>
                <p class="tx-section-subtitle">Détails d'acompte et jalons contractuels de la transaction</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Montant d'acompte / Réservation</label>
                <div class="input-group">
                    <input type="number" step="0.01" min="0" name="reservation_amount" id="reservation_amount"
                           class="form-control @error('reservation_amount') is-invalid @enderror"
                           value="{{ old('reservation_amount', $transaction->reservation_amount ?? '') }}"
                           placeholder="Ex: 50000">
                    <span class="input-group-text">{{ $currency }}</span>
                </div>
                @error('reservation_amount')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text small text-muted">Montant convenu pour formaliser la réservation.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Date de signature du contrat</label>
                <input type="date" name="contract_signed_at" id="contract_signed_at"
                       class="form-control @error('contract_signed_at') is-invalid @enderror"
                       value="{{ old('contract_signed_at', isset($transaction) && $transaction->contract_signed_at ? $transaction->contract_signed_at->format('Y-m-d') : '') }}">
                @error('contract_signed_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small text-muted">Date effective ou prévisionnelle de signature.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Date de paiement complet</label>
                <input type="date" name="payment_completed_at" id="payment_completed_at"
                       class="form-control @error('payment_completed_at') is-invalid @enderror"
                       value="{{ old('payment_completed_at', isset($transaction) && $transaction->payment_completed_at ? $transaction->payment_completed_at->format('Y-m-d') : '') }}">
                @error('payment_completed_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text small text-muted">Règlement final du prix total.</div>
            </div>

            <div class="col-12">
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-0 border-0 bg-warning-subtle text-dark py-2">
                    <i class="bi bi-shield-lock-fill text-warning fs-5"></i>
                    <small>L'enregistrement d'une réservation réserve automatiquement l'appartement dans le CRM et empêche toute autre négociation active sur cette unité.</small>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 06 : SUIVI COMMERCIAL & RENDEZ-VOUS --}}
    <section class="tx-card-section mb-4">
        <div class="tx-section-header">
            <div class="tx-step-circle">06</div>
            <div>
                <h5 class="tx-section-title">Suivi Commercial & Origine</h5>
                <p class="tx-section-subtitle">Commercial en charge et traçabilité du dossier</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    Agent Commercial Responsable <span class="text-danger">*</span>
                </label>
                <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (string)old('user_id', $transaction->user_id ?? auth()->id()) === (string)$u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->email }})
                        </option>
                    @endforeach
                </select>
                @error('user_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Rendez-vous d'origine (Optionnel)</label>
                <select name="appointment_id" id="appointment_id" class="form-select @error('appointment_id') is-invalid @enderror">
                    <option value="">-- Aucun rendez-vous associé --</option>
                    @foreach($appointments as $appt)
                        <option value="{{ $appt->id }}"
                                data-client-id="{{ $appt->client_id }}"
                                data-property-id="{{ $appt->property_id }}"
                                {{ (string)old('appointment_id', $transaction->appointment_id ?? '') === (string)$appt->id ? 'selected' : '' }}>
                            {{ $appt->reference }} — {{ $appt->client->full_name ?? '-' }} ({{ $appt->appointment_date?->format('d/m/Y H:i') ?? '-' }})
                        </option>
                    @endforeach
                </select>
                @error('appointment_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Notes internes & Observations</label>
                <textarea name="notes" id="notes" rows="3" class="form-control" maxlength="5000"
                          placeholder="Ajoutez ici les spécificités de la transaction, conditions suspensives, demandes du client...">{{ old('notes', $transaction->notes ?? '') }}</textarea>
            </div>
        </div>
    </section>

    {{-- SECTION 07 : RÉCAPITULATIF FINAL AVANT ENREGISTREMENT --}}
    <section class="tx-summary-card mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-card-checklist text-gold fs-5"></i>
            <h6 class="mb-0 fw-bold text-emerald">Récapitulatif de la Transaction</h6>
        </div>
        <div class="row g-3">
            <div class="col-md-3">
                <span class="summary-label">Acheteur :</span>
                <div class="summary-val" id="summary-client-name">—</div>
            </div>
            <div class="col-md-3">
                <span class="summary-label">Bien & Projet :</span>
                <div class="summary-val" id="summary-property-ref">—</div>
            </div>
            <div class="col-md-3">
                <span class="summary-label">Prix Convenu :</span>
                <div class="summary-val text-emerald fw-bold" id="summary-sale-price">—</div>
            </div>
            <div class="col-md-3">
                <span class="summary-label">Opération :</span>
                <div class="summary-val" id="summary-status-label">—</div>
            </div>
        </div>
    </section>

    {{-- ACTIONS BUTTONS --}}
    <div class="d-flex justify-content-between align-items-center gap-3 pt-2">
        <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary px-4">
            <i class="bi bi-x-circle me-1"></i> Annuler
        </a>
        <button type="submit" class="btn btn-emerald px-5 py-2 fw-semibold">
            <i class="bi bi-check-circle-fill me-1"></i>
            {{ $isEditing ? 'Enregistrer les modifications' : 'Créer la transaction' }}
        </button>
    </div>

</div>

{{-- CSS STYLES --}}
<style>
.transaction-workflow-container {
    --emerald: #1F4739;
    --emerald-light: #2A5C4A;
    --gold: #C9A227;
    --gold-subtle: #F6F1DF;
    --line: #E2E5E2;
    --card-bg: #FFFFFF;
    color: #1C2420;
}

.text-emerald { color: var(--emerald) !important; }
.text-gold { color: var(--gold) !important; }

.btn-emerald {
    background-color: var(--emerald);
    color: #FFFFFF;
    border: none;
    border-radius: 8px;
    transition: background-color 0.2s ease;
}
.btn-emerald:hover {
    background-color: var(--emerald-light);
    color: #FFFFFF;
}

.tx-card-section {
    background: var(--card-bg);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}

.tx-section-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #F0F2F0;
}

.tx-step-circle {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background-color: var(--gold-subtle);
    color: var(--emerald);
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
}

.tx-section-title {
    margin: 0;
    color: var(--emerald);
    font-weight: 700;
    font-size: 1.05rem;
}

.tx-section-subtitle {
    margin: 2px 0 0;
    font-size: 0.82rem;
    color: #6C757D;
}

.operation-mode-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px 20px;
    border: 2px solid var(--line);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
    background: #FAFCFA;
}
.operation-mode-card:hover {
    border-color: var(--emerald-light);
}
.operation-mode-card.active {
    border-color: var(--emerald);
    background: #F2F7F4;
}
.operation-mode-card .op-icon {
    font-size: 1.6rem;
    color: var(--emerald);
}
.operation-mode-card h6 {
    margin: 0 0 2px;
    font-weight: 700;
    color: var(--emerald);
}

.buyer-preview-box {
    padding: 14px 18px;
    border-radius: 10px;
    background: #F8FAF9;
    border: 1px solid var(--line);
}
.buyer-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--gold-subtle);
    color: var(--emerald);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
}
.buyer-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    font-size: 0.85rem;
    color: #555;
}

/* Property Spec Card */
.property-spec-card {
    border: 1px solid #D5DDD7;
    border-radius: 12px;
    overflow: hidden;
    background: #FFFFFF;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}
.prop-spec-header {
    background: #F4F7F5;
    padding: 14px 20px;
    border-bottom: 1px solid #D5DDD7;
}
.spec-icon-badge {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: var(--emerald);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}
.prop-spec-body {
    padding: 18px 20px;
}
.spec-group-box {
    background: #FAFCFA;
    border: 1px solid #E5EBE7;
    border-radius: 8px;
    padding: 14px 16px;
    height: 100%;
}
.spec-group-title {
    color: var(--emerald);
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
    padding-bottom: 6px;
    border-bottom: 1px dashed #D5DDD7;
}
.spec-item {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    font-size: 0.85rem;
    margin-bottom: 6px;
}
.spec-item .label {
    color: #6C757D;
}
.spec-item .value {
    color: #1C2420;
    text-align: right;
}
.spec-item.highlight-price {
    padding: 6px 8px;
    background: #EAF4EE;
    border-radius: 6px;
}

/* Summary Card */
.tx-summary-card {
    background: #FDFBF4;
    border: 1px solid #EBDFA9;
    border-left: 4px solid var(--gold);
    border-radius: 10px;
    padding: 18px 22px;
}
.summary-label {
    font-size: 0.78rem;
    text-transform: uppercase;
    color: #7A7258;
    font-weight: 600;
    display: block;
    margin-bottom: 2px;
}
.summary-val {
    font-size: 0.95rem;
    color: #1C2420;
    font-weight: 500;
}

/* Edit banner */
.transaction-edit-banner {
    background: #F4F7F5;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 16px 20px;
}
.badge-sub-title {
    font-size: 0.75rem;
    text-transform: uppercase;
    font-weight: 700;
    color: var(--emerald);
}
.status-pill {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    background: #EAF4EE;
    color: var(--emerald);
}
</style>

{{-- JAVASCRIPT LOGIC --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const projectsData = @json($projectsData);
    const currency = @json($currency);

    // Initial selected values
    let selectedProjectId = @json($oldProjectId);
    let selectedPhaseId = @json($oldPhaseId);
    let selectedPropertyId = @json($oldPropertyId);

    // DOM Elements
    const projectSelect = document.getElementById('project_id');
    const phaseSelect = document.getElementById('phase_id');
    const propertySelect = document.getElementById('property_id');
    const phaseHelp = document.getElementById('phase_help_text');
    const propertyHelp = document.getElementById('property_help_text');

    const clientSelect = document.getElementById('client_id');
    const buyerPreview = document.getElementById('buyer-preview-card');
    const buyerName = document.getElementById('buyer-card-name');
    const buyerPhone = document.getElementById('buyer-card-phone');
    const buyerEmail = document.getElementById('buyer-card-email');
    const buyerCity = document.getElementById('buyer-card-city');
    const buyerStatus = document.getElementById('buyer-card-status');

    const previewContainer = document.getElementById('apartment-preview-container');
    const previewTitle = document.getElementById('prop-preview-title');
    const previewRef = document.getElementById('prop-preview-ref');
    const previewMaqRef = document.getElementById('prop-preview-maq-ref');
    const previewType = document.getElementById('prop-preview-type');
    const previewStatus = document.getElementById('prop-preview-status');
    const previewBuilding = document.getElementById('prop-preview-building');

    const specProjectName = document.getElementById('spec-project-name');
    const specProjectCity = document.getElementById('spec-project-city');
    const specPhaseName = document.getElementById('spec-phase-name');
    const specBuilding = document.getElementById('spec-building');
    const specFloorNumber = document.getElementById('spec-floor-number');

    const specSurfaceHabitable = document.getElementById('spec-surface-habitable');
    const specSurfaceTerrasse = document.getElementById('spec-surface-terrasse');
    const specSurfaceCadastrale = document.getElementById('spec-surface-cadastrale');
    const specRooms = document.getElementById('spec-rooms');
    const specOrientationView = document.getElementById('spec-orientation-view');

    const specPrice = document.getElementById('spec-price');
    const specMaquetteConn = document.getElementById('spec-maquette-connection');
    const specGesimoId = document.getElementById('spec-gesimo-id');
    const specMediaBadges = document.getElementById('spec-media-badges');

    const initialPriceDisplay = document.getElementById('initial_price_display');
    const salePriceInput = document.getElementById('sale_price');
    const discountPreview = document.getElementById('discount_preview');

    const statusSelect = document.getElementById('transaction_status');
    const reservationSection = document.getElementById('reservation-section');
    const appointmentSelect = document.getElementById('appointment_id');

    const summaryClient = document.getElementById('summary-client-name');
    const summaryProp = document.getElementById('summary-property-ref');
    const summaryPrice = document.getElementById('summary-sale-price');
    const summaryStatus = document.getElementById('summary-status-label');

    function formatNumber(num) {
        if (num === null || num === undefined || isNaN(num)) return '0';
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(num);
    }

    function formatMoney(amount) {
        return formatNumber(amount) + ' ' + currency;
    }

    // Populate Phases based on Project
    function populatePhases(projectId, targetPhaseId) {
        phaseSelect.innerHTML = '<option value="">-- Sélectionner une phase --</option>';
        propertySelect.innerHTML = '<option value="">-- Sélectionner d\'abord une phase --</option>';
        propertySelect.disabled = true;

        if (!projectId) {
            phaseSelect.innerHTML = '<option value="">-- Sélectionner d\'abord un projet --</option>';
            phaseSelect.disabled = true;
            phaseHelp.textContent = 'Active après choix du projet.';
            return;
        }

        const project = projectsData.find(p => String(p.id) === String(projectId));
        if (!project || !project.phases || project.phases.length === 0) {
            phaseSelect.innerHTML = '<option value="">Aucune tranche disponible pour ce projet</option>';
            phaseSelect.disabled = true;
            phaseHelp.textContent = 'Ce projet ne comporte aucune tranche.';
            return;
        }

        phaseSelect.disabled = false;
        phaseHelp.textContent = project.phases.length + ' tranche(s) disponible(s).';

        project.phases.forEach(phase => {
            const opt = document.createElement('option');
            opt.value = phase.id;
            opt.textContent = phase.name + ' (' + (phase.reference || 'PH-' + phase.id) + ')';
            if (targetPhaseId && String(phase.id) === String(targetPhaseId)) {
                opt.selected = true;
            }
            phaseSelect.appendChild(opt);
        });

        if (targetPhaseId) {
            populateProperties(projectId, targetPhaseId, selectedPropertyId);
        }
    }

    // Populate Properties based on Phase
    function populateProperties(projectId, phaseId, targetPropId) {
        propertySelect.innerHTML = '<option value="">-- Sélectionner un appartement --</option>';

        if (!projectId || !phaseId) {
            propertySelect.innerHTML = '<option value="">-- Sélectionner d\'abord une phase --</option>';
            propertySelect.disabled = true;
            propertyHelp.textContent = 'Active après choix de la tranche.';
            hideApartmentPreview();
            return;
        }

        const project = projectsData.find(p => String(p.id) === String(projectId));
        const phase = project?.phases.find(ph => String(ph.id) === String(phaseId));

        if (!phase || !phase.properties || phase.properties.length === 0) {
            propertySelect.innerHTML = '<option value="">Aucun bien disponible dans cette tranche</option>';
            propertySelect.disabled = true;
            propertyHelp.textContent = 'Aucun appartement disponible ou non réservé.';
            hideApartmentPreview();
            return;
        }

        propertySelect.disabled = false;
        propertyHelp.textContent = phase.properties.length + ' appartement(s) disponible(s).';

        phase.properties.forEach(prop => {
            const opt = document.createElement('option');
            opt.value = prop.id;

            let label = prop.reference;
            if (prop.maquette_reference && prop.maquette_reference !== prop.reference) {
                label += ' (Maq: ' + prop.maquette_reference + ')';
            }
            if (prop.architectural_type) {
                label += ' — ' + prop.architectural_type;
            }
            if (prop.floor !== null) {
                label += ' — Ét.' + prop.floor;
            }
            if (prop.surface_habitable || prop.surface) {
                label += ' — ' + (prop.surface_habitable || prop.surface) + 'm²';
            }
            if (prop.price) {
                label += ' — ' + formatMoney(prop.price);
            }

            opt.textContent = label;
            if (targetPropId && String(prop.id) === String(targetPropId)) {
                opt.selected = true;
            }
            propertySelect.appendChild(opt);
        });

        if (targetPropId) {
            const prop = phase.properties.find(p => String(p.id) === String(targetPropId));
            if (prop) {
                showApartmentPreview(project, phase, prop, false);
            } else {
                hideApartmentPreview();
            }
        } else {
            hideApartmentPreview();
        }
    }

    // Show and fill Apartment Preview Card
    function showApartmentPreview(project, phase, prop, shouldUpdatePrice) {
        if (!prop) {
            hideApartmentPreview();
            return;
        }

        previewTitle.textContent = prop.title || ('Appartement ' + prop.reference);
        previewRef.textContent = prop.reference || '—';
        previewMaqRef.textContent = prop.maquette_reference || '—';
        previewType.textContent = prop.architectural_type || prop.type_name || 'Appartement';
        previewStatus.textContent = prop.status_name || 'Disponible';
        previewStatus.className = 'badge ' + (prop.status_code === 'available' ? 'bg-success' : 'bg-warning text-dark');
        previewBuilding.textContent = prop.building ? ('Bât. ' + prop.building) : 'Bâtiment standard';

        // Group 1
        specProjectName.textContent = project.label + ' (' + project.reference + ')';
        specProjectCity.textContent = project.city || '—';
        specPhaseName.textContent = phase.name + ' (' + (phase.reference || 'PH-' + phase.id) + ')';
        specBuilding.textContent = prop.building || '—';
        specFloorNumber.textContent = (prop.floor !== null ? ('Étage ' + prop.floor) : '—') + (prop.apartment_number ? (' / N° ' + prop.apartment_number) : '');

        // Group 2
        specSurfaceHabitable.textContent = prop.surface_habitable ? (formatNumber(prop.surface_habitable) + ' m²') : (prop.surface ? (formatNumber(prop.surface) + ' m²') : '—');
        specSurfaceTerrasse.textContent = prop.surface_terrasse ? (formatNumber(prop.surface_terrasse) + ' m²') : '—';
        specSurfaceCadastrale.textContent = prop.surface_cadastrale ? (formatNumber(prop.surface_cadastrale) + ' m²') : '—';

        let roomDetails = [];
        if (prop.rooms) roomDetails.push(prop.rooms + ' pièces');
        if (prop.bedrooms) roomDetails.push(prop.bedrooms + ' ch.');
        if (prop.bathrooms) roomDetails.push(prop.bathrooms + ' sdb');
        specRooms.textContent = roomDetails.length > 0 ? roomDetails.join(' / ') : '—';

        let orientView = [];
        if (prop.orientation) orientView.push('Orient. ' + prop.orientation);
        if (prop.view) orientView.push('Vue ' + prop.view);
        specOrientationView.textContent = orientView.length > 0 ? orientView.join(' — ') : '—';

        // Group 3
        specPrice.textContent = prop.price ? formatMoney(prop.price) : '—';
        specMaquetteConn.textContent = prop.maquette_connection_name || 'Aucune (Saisie directe)';
        specGesimoId.textContent = prop.id_gesimo || prop.maquette_reference || '—';

        // Media badges
        specMediaBadges.innerHTML = '';
        let hasMedia = false;
        if (prop.t360) {
            hasMedia = true;
            const b = document.createElement('span');
            b.className = 'badge bg-primary';
            b.innerHTML = '<i class="bi bi-badge-3d me-1"></i>Visite 360°';
            specMediaBadges.appendChild(b);
        }
        if (prop.has_3d) {
            hasMedia = true;
            const b = document.createElement('span');
            b.className = 'badge bg-info text-dark';
            b.innerHTML = '<i class="bi bi-box me-1"></i>3D';
            specMediaBadges.appendChild(b);
        }
        if (prop.has_2d) {
            hasMedia = true;
            const b = document.createElement('span');
            b.className = 'badge bg-secondary';
            b.innerHTML = '<i class="bi bi-map me-1"></i>Plan 2D';
            specMediaBadges.appendChild(b);
        }
        if (!hasMedia) {
            specMediaBadges.innerHTML = '<span class="badge bg-light text-muted border">Aucun média 3D</span>';
        }

        // Commercial price prefill
        initialPriceDisplay.value = prop.price ? formatNumber(prop.price) : '';
        if (shouldUpdatePrice || !salePriceInput.value) {
            salePriceInput.value = prop.price || '';
        }
        updateDiscount();

        previewContainer.classList.remove('d-none');
        updateSummary();
    }

    function hideApartmentPreview() {
        previewContainer.classList.add('d-none');
        initialPriceDisplay.value = '';
        updateDiscount();
        updateSummary();
    }

    // Client card preview
    function updateClientPreview() {
        const selected = clientSelect.options[clientSelect.selectedIndex];
        if (!selected || !selected.value) {
            buyerPreview.classList.add('d-none');
            updateSummary();
            return;
        }

        buyerName.textContent = selected.dataset.name || '—';
        buyerPhone.innerHTML = '<i class="bi bi-telephone me-1"></i>' + (selected.dataset.phone || 'Non renseigné');
        buyerEmail.innerHTML = '<i class="bi bi-envelope me-1"></i>' + (selected.dataset.email || 'Non renseigné');
        buyerCity.innerHTML = '<i class="bi bi-geo-alt me-1"></i>' + (selected.dataset.city || (selected.dataset.address || 'Non renseigné'));

        const st = selected.dataset.status;
        buyerStatus.textContent = st === 'prospect' ? 'Prospect' : 'Client';
        buyerStatus.className = 'badge ' + (st === 'prospect' ? 'bg-warning text-dark' : 'bg-success');

        buyerPreview.classList.remove('d-none');
        updateSummary();
    }

    // Discount / difference calculation
    function updateDiscount() {
        const rawInitial = parseFloat(String(initialPriceDisplay.value).replace(/\s/g, '').replace(',', '.'));
        const rawSale = parseFloat(String(salePriceInput.value).replace(/\s/g, '').replace(',', '.'));

        if (!isNaN(rawInitial) && !isNaN(rawSale) && rawInitial > 0) {
            const diff = rawInitial - rawSale;
            if (diff > 0) {
                discountPreview.value = '- ' + formatMoney(diff) + ' (Remise)';
                discountPreview.className = 'form-control bg-light text-success fw-bold';
            } else if (diff < 0) {
                discountPreview.value = '+ ' + formatMoney(Math.abs(diff)) + ' (Majoration)';
                discountPreview.className = 'form-control bg-light text-danger fw-bold';
            } else {
                discountPreview.value = 'Prix conforme au catalogue';
                discountPreview.className = 'form-control bg-light text-muted';
            }
        } else {
            discountPreview.value = 'Aucune différence';
            discountPreview.className = 'form-control bg-light text-muted';
        }
    }

    // Reservation visibility toggle
    function updateReservationSection() {
        const st = statusSelect.value;
        const isRes = ['reservation', 'contrat_signe', 'paiement', 'vendu'].includes(st);
        if (isRes) {
            reservationSection.classList.remove('d-none');
        } else {
            reservationSection.classList.add('d-none');
        }

        document.querySelectorAll('.operation-mode-card').forEach(card => {
            const target = card.dataset.targetStatus;
            if (target === 'reservation' && isRes) {
                card.classList.add('active');
            } else if (target === 'negociation' && !isRes) {
                card.classList.add('active');
            } else {
                card.classList.remove('active');
            }
        });

        updateSummary();
    }

    // Final summary updater
    function updateSummary() {
        const clientOpt = clientSelect.options[clientSelect.selectedIndex];
        summaryClient.textContent = (clientOpt && clientOpt.value) ? clientOpt.dataset.name : 'Non sélectionné';

        const pId = projectSelect.value;
        const phId = phaseSelect.value;
        const propId = propertySelect.value;

        if (pId && phId && propId) {
            const project = projectsData.find(p => String(p.id) === String(pId));
            const phase = project?.phases.find(ph => String(ph.id) === String(phId));
            const prop = phase?.properties.find(p => String(p.id) === String(propId));
            if (prop) {
                summaryProp.textContent = prop.reference + ' (' + project.label + ' / ' + phase.name + ')';
            } else {
                summaryProp.textContent = 'Bien #' + propId;
            }
        } else {
            summaryProp.textContent = 'Aucun bien sélectionné';
        }

        const saleVal = parseFloat(salePriceInput.value);
        summaryPrice.textContent = !isNaN(saleVal) && saleVal > 0 ? formatMoney(saleVal) : 'À définir';

        const stOpt = statusSelect.options[statusSelect.selectedIndex];
        summaryStatus.textContent = stOpt ? stOpt.textContent.trim() : 'Négociation';
    }

    // Event Listeners
    projectSelect.addEventListener('change', function () {
        selectedProjectId = this.value;
        selectedPhaseId = '';
        selectedPropertyId = '';
        populatePhases(selectedProjectId, null);
    });

    phaseSelect.addEventListener('change', function () {
        selectedPhaseId = this.value;
        selectedPropertyId = '';
        populateProperties(selectedProjectId, selectedPhaseId, null);
    });

    propertySelect.addEventListener('change', function () {
        selectedPropertyId = this.value;
        const project = projectsData.find(p => String(p.id) === String(selectedProjectId));
        const phase = project?.phases.find(ph => String(ph.id) === String(selectedPhaseId));
        const prop = phase?.properties.find(p => String(p.id) === String(selectedPropertyId));
        if (prop) {
            showApartmentPreview(project, phase, prop, true);
        } else {
            hideApartmentPreview();
        }
    });

    clientSelect.addEventListener('change', updateClientPreview);
    salePriceInput.addEventListener('input', function () {
        updateDiscount();
        updateSummary();
    });
    statusSelect.addEventListener('change', updateReservationSection);

    document.querySelectorAll('.operation-mode-card').forEach(card => {
        card.addEventListener('click', function () {
            const target = this.dataset.targetStatus;
            statusSelect.value = target;
            updateReservationSection();
        });
    });

    appointmentSelect?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.dataset.clientId) {
            clientSelect.value = opt.dataset.clientId;
            updateClientPreview();
        }
        if (opt && opt.dataset.propertyId) {
            const targetPropId = opt.dataset.propertyId;
            for (const prj of projectsData) {
                for (const ph of prj.phases) {
                    const match = ph.properties.find(p => String(p.id) === String(targetPropId));
                    if (match) {
                        projectSelect.value = prj.id;
                        selectedProjectId = prj.id;
                        populatePhases(prj.id, ph.id);
                        selectedPhaseId = ph.id;
                        populateProperties(prj.id, ph.id, targetPropId);
                        selectedPropertyId = targetPropId;
                        return;
                    }
                }
            }
        }
    });

    // Initial state hydration
    if (selectedProjectId) {
        projectSelect.value = selectedProjectId;
        populatePhases(selectedProjectId, selectedPhaseId);
    }
    updateClientPreview();
    updateReservationSection();
    updateSummary();
});
</script>
