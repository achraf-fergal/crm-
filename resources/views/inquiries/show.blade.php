@extends('layouts.admin-pro')

@section('page-eyebrow', 'Demande')
@section('page-title', $inquiry->reference)

@php
$statusColor = match ($inquiry->status) {
    'new' => '#2563EB',
    'assigned' => '#0D6EFD',
    'contacted' => '#7C3AED',
    'in_progress' => '#D97706',
    'reschedule_requested' => '#F59E0B',
    'converted' => '#059669',
    'processed' => '#10B981',
    'cancelled' => '#DC2626',
    default => '#64748B',
};

$types = [
    'contact' => ['label' => 'Contact', 'icon' => 'ri-mail-line'],
    'visit' => ['label' => 'Visite', 'icon' => 'ri-calendar-check-line'],
    'info_project' => ['label' => 'Info projet', 'icon' => 'ri-building-line'],
    'info_property' => ['label' => 'Info bien', 'icon' => 'ri-home-line'],
    'purchase' => ['label' => "Demande d'achat", 'icon' => 'ri-home-heart-line'],
    'reservation' => ['label' => 'Demande de réservation', 'icon' => 'ri-bookmark-line'],
];

$d = $inquiry->details ?? [];
$hasDetails = !empty($d) && is_array($d);
$customer = $d['customer'] ?? $d['requester'] ?? [];
$buyer = $d['buyer'] ?? [];
$financing = $d['financing'] ?? [];
$purchase = $d['purchase'] ?? [];
$reservation = $d['reservation'] ?? [];
$coAcquirer = $d['co_acquirer'] ?? [];
$contact = $d['contact'] ?? [];
$consent = $d['consent'] ?? [];
$propSnapshot = $d['property_snapshot'] ?? [];
$linkage = $d['client_linkage'] ?? [];
$maquette = $d['maquette'] ?? [];
$identityDocs = $d['identity_documents'] ?? [];
$chequeDetails = $d['cheque_details'] ?? [];

$buyerTypeLabels = [
    'individual' => 'Particulier',
    'company' => 'Société / Personne morale',
];

$financingModeLabels = [
    'cash' => 'Fonds propres / Comptant',
    'bank_credit' => 'Crédit bancaire',
    'bank_loan' => 'Crédit bancaire',
    'mixed' => 'Mixte (Fonds propres + Crédit)',
    'cheque' => 'Paiement par chèque',
    'undecided' => 'En cours de réflexion',
];

$financingStatusLabels = [
    'approved' => 'Crédit accordé',
    'pre_approved' => 'Accord de principe obtenu',
    'in_progress' => 'Dossier déposé / En cours d’instruction',
    'not_started' => 'Démarches non débutées',
];

$purchasePurposeLabels = [
    'primary_residence' => 'Résidence principale',
    'main_residence' => 'Résidence principale',
    'secondary_residence' => 'Résidence secondaire',
    'rental_investment' => 'Investissement locatif',
    'professional_investment' => 'Usage professionnel',
    'other' => 'Autre projet',
];

$purchaseTimelineLabels = [
    'immediately' => 'Immédiatement (moins d’un mois)',
    'immediate' => 'Immédiat (sous 1 mois)',
    'within_1_month' => 'Moins d’un mois',
    '1_3_months' => 'Dans 1 à 3 mois',
    'under_3_months' => 'Moins de 3 mois',
    '3_6_months' => 'Dans 3 à 6 mois',
    '3_to_6_months' => '3 à 6 mois',
    'over_6_months' => 'Plus de 6 mois',
    'flexible' => 'Flexible / Selon opportunité',
    'undecided' => 'Non déterminé',
];

$reservationTimelineLabels = [
    'immediately' => 'Immédiatement',
    'immediate' => 'Immédiat (cette semaine)',
    'within_7_days' => 'Sous 7 jours',
    'within_30_days' => 'Sous 30 jours',
    'under_1_month' => 'Sous 30 jours',
    '1_to_3_months' => '1 à 3 mois',
    'later' => 'Plus tard',
    'not_decided' => 'Pas encore fixé',
    'undecided' => 'À définir',
];

$readinessLabels = [
    'ready_to_proceed' => 'Prêt à concrétiser l’achat',
    'ready_to_reserve' => 'Prêt à réserver dès maintenant',
    'ready_to_sign' => 'Prêt à signer rapidement',
    'financing_in_progress' => 'Financement en cours d’étude',
    'needs_reservation_details' => 'Précisions souhaitées avant signature',
    'needs_financing_confirmation' => 'En attente d’accord bancaire',
    'wants_commercial_appointment' => 'Souhaite un échange préalable',
    'comparing_options' => 'En phase de comparaison',
    'decision_in_progress' => 'Décision en cours / Comparaison',
    'needs_advice' => 'Besoin de conseils préalables',
    'exploring' => 'Prise d’informations / Exploration',
];

$infoRequestedCatalog = [
    'reservation_conditions' => 'Conditions contractuelles de réservation',
    'reservation_amount' => 'Montant du dépôt et modalités financières',
    'payment_modalities' => 'Modalités et calendrier des règlements',
    'required_documents' => 'Liste des pièces justificatives requises',
    'availability_confirmation' => 'Confirmation ferme de disponibilité',
    'preliminary_contract' => 'Projet de contrat préliminaire de réservation',
    'technical_specs' => 'Notice descriptive & fiches techniques',
    'floor_plan' => 'Plan coté détaillé',
    'delivery_schedule' => 'Calendrier prévisionnel de livraison',
    'financing_simulation' => 'Simulation financière & échéancier',
    'co_ownership_rules' => 'Règlement de copropriété',
];

$contactMethodLabels = [
    'phone' => 'Téléphone',
    'whatsapp' => 'WhatsApp',
    'email' => 'Email',
];

$contactTimeLabels = [
    'morning' => 'Matinée (09h00 - 12h00)',
    'afternoon' => 'Après-midi (14h00 - 18h00)',
    'evening' => 'Fin de journée (18h00 - 20h00)',
    'anytime' => 'Indifférent / Tout moment',
];

$languageLabels = [
    'fr' => 'Français',
    'ar' => 'العربية (Arabe)',
    'en' => 'English',
];

$isAdmin = auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']);
$isAssignedCommercial = auth()->id() === $inquiry->assigned_to;
$canManage = $isAdmin || $isAssignedCommercial;
@endphp

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center"
                 style="width:56px;height:56px;background:{{ $statusColor }}15;color:{{ $statusColor }};">
                <i class="{{ $types[$inquiry->inquiry_type]['icon'] ?? 'ri-question-line' }} fs-4"></i>
            </div>
            <div>
                <span class="badge mb-1" style="background:{{ $statusColor }}20; color:{{ $statusColor }};">
                    {{ $statuses[$inquiry->status] ?? $inquiry->status }}
                </span>
                <div class="text-muted small">Créée le {{ $inquiry->created_at->format('d/m/Y H:i') }}</div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ri-arrow-left-line me-1"></i>Retour
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Colonne principale --}}
        <div class="col-lg-8">

            @if($hasDetails || $inquiry->isAcquisition())
                {{-- DOSSIER D'ACQUISITION (ACHAT / RÉSERVATION) --}}
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                    <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width:40px;height:40px;">
                                <i class="{{ $inquiry->isPurchase() ? 'ri-home-heart-line' : 'ri-bookmark-line' }} fs-5"></i>
                            </div>
                            <div>
                                <h5 class="card-title mb-0 fw-bold">Dossier d'acquisition : {{ $inquiry->isPurchase() ? "Demande d'achat" : "Demande de réservation" }}</h5>
                                <small class="text-muted">Référence dossier : {{ $inquiry->reference }}</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if(!empty($d['source']))
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><i class="ri-globe-line me-1"></i>Source : {{ $d['source'] }}</span>
                            @endif
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Schéma v{{ $d['schema_version'] ?? '2.0' }}</span>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- 1. Informations client --}}
                        <div class="mb-4 pb-4 border-bottom">
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-user-3-line text-primary"></i> 1. Informations du client acquéreur
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Nom & prénom</div>
                                    <div class="fw-semibold">{{ trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?: ($inquiry->client?->full_name ?? '—') }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    @php
                                        $accountUser = $inquiry->client?->user ?? ($d['account']['user_id'] ?? null ? \App\Models\User::find($d['account']['user_id']) : null);
                                        $hasVerifiedEmail = (bool) ($accountUser?->email_verified_at);
                                    @endphp
                                    <div class="text-muted small">Email ({{ $hasVerifiedEmail ? 'compte vérifié' : 'compte utilisateur' }})</div>
                                    <div class="fw-semibold text-break">{{ $customer['email'] ?? $inquiry->client?->email ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Téléphone principal</div>
                                    <div class="fw-semibold">{{ $customer['phone'] ?? $inquiry->client?->phone ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Téléphone secondaire</div>
                                    <div class="fw-semibold">{{ $customer['secondary_phone'] ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Langue de communication</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-light text-dark border">
                                            {{ $languageLabels[$customer['communication_language'] ?? 'fr'] ?? ($customer['communication_language'] ?? 'Français') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Pays de résidence</div>
                                    <div class="fw-semibold">{{ $customer['country_of_residence'] ?? 'Maroc' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Ville</div>
                                    <div class="fw-semibold">{{ $customer['city'] ?? $inquiry->client?->city ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Numéro CIN / CNI</div>
                                    <div class="fw-bold font-monospace text-primary">{{ $customer['cin'] ?? $identityDocs['cin_number'] ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-8">
                                    <div class="text-muted small">Adresse</div>
                                    <div class="fw-semibold">{{ $customer['address'] ?? $inquiry->client?->address ?? '—' }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- 2. Bien & Projet --}}
                        <div class="mb-4 pb-4 border-bottom">
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-building-2-line text-primary"></i> 2. Bien et Projet concernés
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Bien</div>
                                    <div class="fw-semibold">{{ $propSnapshot['title'] ?? $inquiry->property?->title ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Référence bien</div>
                                    <div class="fw-semibold text-primary font-monospace">{{ $propSnapshot['reference'] ?? $inquiry->property?->reference ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Prix catalogue / affiché</div>
                                    <div class="fw-bold text-success">{{ isset($propSnapshot['price']) ? number_format($propSnapshot['price'], 0, ',', ' ') . ' MAD' : (isset($inquiry->property?->price) ? number_format($inquiry->property->price, 0, ',', ' ') . ' MAD' : '—') }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Surface</div>
                                    <div class="fw-semibold">{{ !empty($propSnapshot['surface']) ? number_format($propSnapshot['surface'], 2, ',', ' ') . ' m²' : (!empty($inquiry->property?->surface) ? number_format($inquiry->property->surface, 2, ',', ' ') . ' m²' : '—') }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Projet</div>
                                    <div class="fw-semibold">{{ $propSnapshot['project_name'] ?? $inquiry->project?->label ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Intégration Maquette 3D</div>
                                    <div class="fw-semibold">
                                        @if(!empty($maquette['apartment_id']))
                                            <span class="badge bg-info-subtle text-info border border-info-subtle"><i class="ri-scan-line me-1"></i>Apt : {{ $maquette['apartment_id'] }}</span>
                                        @else
                                            <span class="text-muted">Direct / Portail</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Profil acquéreur --}}
                        <div class="mb-4 pb-4 border-bottom">
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-user-star-line text-primary"></i> 3. Profil de l'acquéreur
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Type d'acquéreur</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            {{ $buyerTypeLabels[$buyer['type'] ?? 'individual'] ?? ($buyer['type'] ?? 'Particulier') }}
                                        </span>
                                    </div>
                                </div>
                                @if(($buyer['type'] ?? 'individual') === 'company')
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Raison sociale / Société</div>
                                        <div class="fw-semibold">{{ $buyer['company_name'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Représentant légal</div>
                                        <div class="fw-semibold">{{ $buyer['representative_name'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Fonction du représentant</div>
                                        <div class="fw-semibold">{{ $buyer['representative_function'] ?? '—' }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- 4. Financement --}}
                        <div class="mb-4 pb-4 border-bottom">
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-money-dollar-circle-line text-primary"></i> 4. Modalités de financement
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Mode de financement</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            {{ $financingModeLabels[$financing['mode'] ?? ''] ?? ($financing['mode'] ?? 'Non précisé') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Statut des démarches bancaires</div>
                                    <div class="fw-semibold">
                                        @if(!empty($financing['status']))
                                            <span class="badge bg-light text-dark border">
                                                {{ $financingStatusLabels[$financing['status']] ?? $financing['status'] }}
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Banque pressentie / Partenaire</div>
                                    <div class="fw-semibold">{{ $financing['bank_name'] ?? '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Budget total estimé</div>
                                    <div class="fw-semibold">{{ isset($financing['estimated_budget']) && is_numeric($financing['estimated_budget']) ? number_format($financing['estimated_budget'], 0, ',', ' ') . ' MAD' : '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Apport personnel</div>
                                    <div class="fw-semibold">{{ isset($financing['personal_contribution']) && is_numeric($financing['personal_contribution']) ? number_format($financing['personal_contribution'], 0, ',', ' ') . ' MAD' : '—' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Montant emprunt envisagé</div>
                                    <div class="fw-semibold">{{ isset($financing['estimated_credit']) && is_numeric($financing['estimated_credit']) ? number_format($financing['estimated_credit'], 0, ',', ' ') . ' MAD' : '—' }}</div>
                                </div>
                                @if(($financing['mode'] ?? '') === 'cheque' || !empty($chequeDetails))
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Numéro du chèque</div>
                                        <div class="fw-bold font-monospace text-primary">{{ $chequeDetails['cheque_number'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Banque émettrice</div>
                                        <div class="fw-semibold">{{ $chequeDetails['cheque_bank'] ?? '—' }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- 5. Spécificités Achat (si achat) --}}
                        @if($inquiry->isPurchase() || !empty($purchase))
                            <div class="mb-4 pb-4 border-bottom">
                                <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                    <i class="ri-home-heart-line text-primary"></i> 5. Spécificités de la demande d'Achat
                                </h6>
                                <div class="row g-3">
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Objectif d'achat</div>
                                        <div class="fw-semibold">
                                            {{ $purchasePurposeLabels[$purchase['purpose'] ?? ''] ?? ($purchase['purpose'] ?? '—') }}
                                            @if(!empty($purchase['purpose_other']))
                                                <div class="text-muted small mt-1"><em>Précision : {{ $purchase['purpose_other'] }}</em></div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Horizon prévisionnel</div>
                                        <div class="fw-semibold">{{ $purchaseTimelineLabels[$purchase['timeline'] ?? ''] ?? ($purchase['timeline'] ?? '—') }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Degré de décision</div>
                                        <div class="fw-semibold">{{ $readinessLabels[$purchase['readiness'] ?? ''] ?? ($purchase['readiness'] ?? '—') }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Bien actuel à vendre en préalable</div>
                                        <div class="fw-semibold">
                                            @php
                                                $propSell = $purchase['current_property_to_sell'] ?? null;
                                            @endphp
                                            @if($propSell === 'yes' || $propSell === true || $propSell === 1 || $propSell === '1')
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Oui, vente préalable requise</span>
                                            @elseif($propSell === 'not_applicable')
                                                <span class="badge bg-light text-muted border">Non applicable</span>
                                            @elseif($propSell !== null)
                                                <span class="badge bg-light text-muted border">Non</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Besoin d'accompagnement bancaire</div>
                                        <div class="fw-semibold">
                                            @php
                                                $finAssist = $purchase['needs_financing_assistance'] ?? null;
                                            @endphp
                                            @if($finAssist === 'yes' || $finAssist === true || $finAssist === 1 || $finAssist === '1')
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Oui, assistance souhaitée</span>
                                            @elseif($finAssist !== null)
                                                <span class="badge bg-light text-muted border">Non</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 6. Spécificités Réservation (si réservation) --}}
                        @if($inquiry->isReservation() || !empty($reservation))
                            <div class="mb-4 pb-4 border-bottom">
                                <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                    <i class="ri-bookmark-line text-primary"></i> 6. Spécificités de la demande de Réservation
                                </h6>
                                <div class="row g-3">
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Horizon de concrétisation</div>
                                        <div class="fw-semibold">{{ $reservationTimelineLabels[$reservation['timeline'] ?? ''] ?? ($reservation['timeline'] ?? '—') }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Niveau d'avancement</div>
                                        <div class="fw-semibold">{{ $readinessLabels[$reservation['readiness'] ?? ''] ?? ($reservation['readiness'] ?? '—') }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Date de signature souhaitée</div>
                                        <div class="fw-semibold">{{ !empty($reservation['desired_date']) ? \Carbon\Carbon::parse($reservation['desired_date'])->format('d/m/Y') : 'Non précisée' }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <div class="text-muted small">Rendez-vous de réservation sollicité</div>
                                        <div class="fw-semibold">
                                            @php
                                                $resAppt = $reservation['appointment_requested'] ?? null;
                                                $hasAppt = $resAppt === 'yes' || $resAppt === true || $resAppt === 1 || $resAppt === '1';
                                            @endphp
                                            <span class="badge {{ $hasAppt ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }}">
                                                {{ $hasAppt ? 'Oui, entretien souhaité (à caler selon préférences de contact)' : 'Non' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="text-muted small mb-1">Informations & pièces sollicitées par le client</div>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse(($reservation['information_requested'] ?? []) as $infoItem)
                                                <span class="badge bg-light text-dark border"><i class="ri-file-text-line me-1 text-primary"></i>{{ $infoRequestedCatalog[$infoItem] ?? $infoItem }}</span>
                                            @empty
                                                <span class="text-muted small">Aucune pièce spécifique cochée.</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    @if(!empty($reservation['message']))
                                        <div class="col-12">
                                            <div class="text-muted small mb-1">Message spécifique à la réservation</div>
                                            <div class="p-3 bg-light rounded border small">{{ $reservation['message'] }}</div>
                                        </div>
                                    @endif
                                    <div class="col-12">
                                        <div class="alert alert-info py-2 px-3 mb-0 small d-flex align-items-center gap-2">
                                            <i class="ri-information-line fs-5"></i>
                                            <div><strong>Note d'information réservation :</strong> Les modalités de dépôt de garantie et d'échéancier sont formalisées avec le promoteur lors de la convention préliminaire; aucun versement en ligne n'est débité sur le portail.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 7. Co-acquéreur --}}
                        @if(!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name']))
                            <div class="mb-4 pb-4 border-bottom">
                                <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                    <i class="ri-user-add-line text-primary"></i> 7. Informations du co-acquéreur
                                </h6>
                                <div class="row g-3">
                                    <div class="col-sm-6 col-md-3">
                                        <div class="text-muted small">Nom complet</div>
                                        <div class="fw-semibold">{{ ($coAcquirer['first_name'] ?? '') . ' ' . ($coAcquirer['last_name'] ?? '') }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-3">
                                        <div class="text-muted small">Téléphone</div>
                                        <div class="fw-semibold">{{ $coAcquirer['phone'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-sm-6 col-md-3">
                                        <div class="text-muted small">Email</div>
                                        <div class="fw-semibold">{{ $coAcquirer['email'] ?? '—' }}</div>
                                    </div>
                                    @if(!empty($coAcquirer['cin_number']))
                                        <div class="col-sm-6 col-md-3">
                                            <div class="text-muted small">Numéro CIN</div>
                                            <div class="fw-bold font-monospace text-primary">{{ $coAcquirer['cin_number'] }}</div>
                                        </div>
                                    @endif
                                    <div class="col-sm-6 col-md-3">
                                        <div class="text-muted small">Déclaration de mandat / accord</div>
                                        <div class="fw-semibold">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="ri-shield-check-line me-1"></i>Déclaré et garanti par le demandeur principal
                                            </span>
                                            @if(!empty($coAcquirer['declared_at']))
                                                <div class="text-muted small mt-1">{{ \Carbon\Carbon::parse($coAcquirer['declared_at'])->format('d/m/Y H:i') }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 8. Préférences de contact --}}
                        <div class="mb-4 pb-4 border-bottom">
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-customer-service-2-line text-primary"></i> 8. Préférences de contact et disponibilité
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Canal privilégié</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-light text-dark border">
                                            @if(($contact['preferred_method'] ?? '') === 'whatsapp')
                                                <i class="ri-whatsapp-line text-success me-1"></i>WhatsApp
                                            @elseif(($contact['preferred_method'] ?? '') === 'email')
                                                <i class="ri-mail-line text-primary me-1"></i>Email
                                            @else
                                                <i class="ri-phone-line text-primary me-1"></i>Téléphone
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Plage horaire souhaitée</div>
                                    <div class="fw-semibold">{{ $contactTimeLabels[$contact['preferred_time'] ?? 'anytime'] ?? ($contact['preferred_time'] ?? 'Indifférent') }}</div>
                                </div>
                                @if(!empty($inquiry->message))
                                    <div class="col-12">
                                        <div class="text-muted small mb-1">Message / Instructions du client</div>
                                        <div class="p-3 bg-light rounded border">{{ $inquiry->message }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- 9. Pièces justificatives & Documents d'identité (CIN & Chèque) --}}
                        @php
                            $cinRecto = $identityDocs['cin_recto'] ?? null;
                            $cinVerso = $identityDocs['cin_verso'] ?? null;
                            $cinNum = $identityDocs['cin_number'] ?? $customer['cin'] ?? null;
                            $coCinRecto = $coAcquirer['cin_recto_path'] ?? null;
                            $coCinVerso = $coAcquirer['cin_verso_path'] ?? null;
                            $coCinNum = $coAcquirer['cin_number'] ?? null;
                            $chequeImg = $chequeDetails['cheque_image'] ?? null;
                            $hasAnyDocs = $cinRecto || $cinVerso || $cinNum || $coCinRecto || $coCinVerso || $chequeImg;
                        @endphp
                        @if($hasAnyDocs)
                            <div class="mb-4 pb-4 border-bottom">
                                <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                    <i class="ri-attachment-2 text-primary"></i> 9. Pièces justificatives & Documents d'identité
                                </h6>
                                <div class="row g-3">
                                    {{-- CIN Demandeur Principal --}}
                                    @if($cinRecto || $cinVerso || $cinNum)
                                        <div class="col-12">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="ri-id-card-line text-primary fs-5"></i>
                                                <strong class="text-navy">Carte d'Identité Nationale (Demandeur principal)</strong>
                                                @if($cinNum)
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">{{ $cinNum }}</span>
                                                @endif
                                            </div>
                                            <div class="row g-3">
                                                @if($cinRecto)
                                                    @php
                                                        $isPdfRecto = str_ends_with(strtolower($cinRecto), '.pdf');
                                                        $urlRecto = asset('storage/' . $cinRecto);
                                                    @endphp
                                                    <div class="col-sm-6 col-md-4">
                                                        <div class="card h-100 border shadow-none" style="background:#f8fafc;">
                                                            <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                                <small class="fw-semibold text-navy"><i class="ri-file-user-line me-1 text-primary"></i>Face avant (Recto)</small>
                                                                <a href="{{ $urlRecto }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">
                                                                    <i class="ri-external-link-line me-1"></i>Ouvrir
                                                                </a>
                                                            </div>
                                                            <div class="card-body p-2 text-center d-flex align-items-center justify-content-center" style="min-height:140px;">
                                                                @if($isPdfRecto)
                                                                    <div>
                                                                        <i class="ri-file-pdf-2-line text-danger" style="font-size:3rem;"></i>
                                                                        <div class="small text-muted mt-1">Fichier PDF</div>
                                                                    </div>
                                                                @else
<a href="{{ route('inquiries.attachments.download', [
    'inquiry' => $inquiry,
    'key' => 'cin_recto'
]) }}">
   CIN Recto
</a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif

                                                @if($cinVerso)
                                                    @php
                                                        $isPdfVerso = str_ends_with(strtolower($cinVerso), '.pdf');
                                                        $urlVerso = asset('storage/' . $cinVerso);
                                                    @endphp
                                                    <div class="col-sm-6 col-md-4">
                                                        <div class="card h-100 border shadow-none" style="background:#f8fafc;">
                                                            <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                                <small class="fw-semibold text-navy"><i class="ri-file-user-line me-1 text-primary"></i>Face arrière (Verso)</small>
                                                                <a href="{{ $urlVerso }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">
                                                                    <i class="ri-external-link-line me-1"></i>Ouvrir
                                                                </a>
                                                            </div>
                                                            <div class="card-body p-2 text-center d-flex align-items-center justify-content-center" style="min-height:140px;">
                                                                @if($isPdfVerso)
                                                                    <div>
                                                                        <i class="ri-file-pdf-2-line text-danger" style="font-size:3rem;"></i>
                                                                        <div class="small text-muted mt-1">Fichier PDF</div>
                                                                    </div>
                                                                @else
                                                                    <a href="{{ route('inquiries.attachments.download', [
                                                                        'inquiry' => $inquiry,
                                                                        'key' => 'cin_verso'
                                                                    ]) }}">
                                                                        <img src="{{ $urlVerso }}" alt="CIN Verso" class="img-fluid rounded border" style="max-height:130px; object-fit:contain;">
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    {{-- CIN Co-acquéreur --}}
                                    @if($coCinRecto || $coCinVerso || $coCinNum)
                                        <div class="col-12 mt-3">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="ri-id-card-line text-primary fs-5"></i>
                                                <strong class="text-navy">Carte d'Identité Nationale (Co-acquéreur)</strong>
                                                @if($coCinNum)
                                                    <span class="badge bg-secondary-subtle text-secondary border font-monospace">{{ $coCinNum }}</span>
                                                @endif
                                            </div>
                                            <div class="row g-3">
                                                @if($coCinRecto)
                                                    @php
                                                        $isPdfCoRecto = str_ends_with(strtolower($coCinRecto), '.pdf');
                                                        $urlCoRecto = asset('storage/' . $coCinRecto);
                                                    @endphp
                                                    <div class="col-sm-6 col-md-4">
                                                        <div class="card h-100 border shadow-none" style="background:#f8fafc;">
                                                            <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                                <small class="fw-semibold text-navy"><i class="ri-file-user-line me-1 text-primary"></i>Co-acquéreur — Face avant</small>
                                                                <a href="{{ $urlCoRecto }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">
                                                                    <i class="ri-external-link-line me-1"></i>Ouvrir
                                                                </a>
                                                            </div>
                                                            <div class="card-body p-2 text-center d-flex align-items-center justify-content-center" style="min-height:140px;">
                                                                @if($isPdfCoRecto)
                                                                    <div>
                                                                        <i class="ri-file-pdf-2-line text-danger" style="font-size:3rem;"></i>
                                                                        <div class="small text-muted mt-1">Fichier PDF</div>
                                                                    </div>
                                                                @else
                                                                    <a href="{{ $urlCoRecto }}" target="_blank">
                                                                        <img src="{{ $urlCoRecto }}" alt="CIN Co-acquéreur Recto" class="img-fluid rounded border" style="max-height:130px; object-fit:contain;">
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif

                                                @if($coCinVerso)
                                                    @php
                                                        $isPdfCoVerso = str_ends_with(strtolower($coCinVerso), '.pdf');
                                                        $urlCoVerso = asset('storage/' . $coCinVerso);
                                                    @endphp
                                                    <div class="col-sm-6 col-md-4">
                                                        <div class="card h-100 border shadow-none" style="background:#f8fafc;">
                                                            <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                                <small class="fw-semibold text-navy"><i class="ri-file-user-line me-1 text-primary"></i>Co-acquéreur — Face arrière</small>
                                                                <a href="{{ $urlCoVerso }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">
                                                                    <i class="ri-external-link-line me-1"></i>Ouvrir
                                                                </a>
                                                            </div>
                                                            <div class="card-body p-2 text-center d-flex align-items-center justify-content-center" style="min-height:140px;">
                                                                @if($isPdfCoVerso)
                                                                    <div>
                                                                        <i class="ri-file-pdf-2-line text-danger" style="font-size:3rem;"></i>
                                                                        <div class="small text-muted mt-1">Fichier PDF</div>
                                                                    </div>
                                                                @else
                                                                    <a href="{{ $urlCoVerso }}" target="_blank">
                                                                        <img src="{{ $urlCoVerso }}" alt="CIN Co-acquéreur Verso" class="img-fluid rounded border" style="max-height:130px; object-fit:contain;">
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Chèque bancaire --}}
                                    @if($chequeImg || !empty($chequeDetails['cheque_number']))
                                        <div class="col-12 mt-3">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <i class="ri-bank-card-line text-success fs-5"></i>
                                                <strong class="text-navy">Justificatif de paiement par chèque</strong>
                                                @if(!empty($chequeDetails['cheque_number']))
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">N° {{ $chequeDetails['cheque_number'] }}</span>
                                                @endif
                                                @if(!empty($chequeDetails['cheque_bank']))
                                                    <span class="badge bg-light text-dark border">{{ $chequeDetails['cheque_bank'] }}</span>
                                                @endif
                                            </div>
                                            @if($chequeImg)
                                                @php
                                                    $isPdfCheque = str_ends_with(strtolower($chequeImg), '.pdf');
                                                    $urlCheque = asset('storage/' . $chequeImg);
                                                @endphp
                                                <div class="row g-3">
                                                    <div class="col-sm-6 col-md-4">
                                                        <div class="card h-100 border shadow-none" style="background:#f8fafc;">
                                                            <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                                                <small class="fw-semibold text-navy"><i class="ri-file-image-line me-1 text-success"></i>Copie du chèque</small>
                                                                <a href="{{ $urlCheque }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:0.75rem;">
                                                                    <i class="ri-external-link-line me-1"></i>Ouvrir
                                                                </a>
                                                            </div>
                                                            <div class="card-body p-2 text-center d-flex align-items-center justify-content-center" style="min-height:140px;">
                                                                @if($isPdfCheque)
                                                                    <div>
                                                                        <i class="ri-file-pdf-2-line text-danger" style="font-size:3rem;"></i>
                                                                        <div class="small text-muted mt-1">Fichier PDF</div>
                                                                    </div>
                                                                @else
                                                                    <a href="{{ $urlCheque }}" target="_blank">
                                                                        <img src="{{ $urlCheque }}" alt="Chèque" class="img-fluid rounded border" style="max-height:130px; object-fit:contain;">
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- 10. Consentements & Traçabilité --}}
                        <div>
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 d-flex align-items-center gap-2">
                                <i class="ri-shield-check-line text-primary"></i> 10. Consentements & Traçabilité
                            </h6>
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Protection des données (Loi 09-08 / CNDP)</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="ri-check-line me-1"></i>Acceptée
                                        </span>
                                        @if(!empty($consent['privacy_recorded_at']))
                                            <div class="text-muted small mt-1">{{ \Carbon\Carbon::parse($consent['privacy_recorded_at'])->format('d/m/Y H:i:s') }}</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Consentement marketing</div>
                                    <div class="fw-semibold">
                                        @if(!empty($consent['marketing']))
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="ri-check-line me-1"></i>Accordé</span>
                                        @else
                                            <span class="badge bg-light text-muted border">Non consenti</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Rapprochement profil CRM</div>
                                    <div class="fw-semibold">
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                            {{ $linkage['status'] ?? 'Vérifié' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Informations de la demande --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-file-info-line me-2 text-primary"></i>Informations de la demande</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Type</div>
                            <div class="fw-medium d-flex align-items-center gap-2">
                                <i class="{{ $types[$inquiry->inquiry_type]['icon'] ?? 'ri-question-line' }} text-muted"></i>
                                {{ $types[$inquiry->inquiry_type]['label'] ?? $inquiry->inquiry_type }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Sujet</div>
                            <div class="fw-medium">{{ $inquiry->subject ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Source</div>
                            <div class="fw-medium">{{ $inquiry->client?->source ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Commercial affecté</div>
                            <div class="fw-medium">{{ $inquiry->assignedTo?->name ?? 'Non affecté' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted text-uppercase mb-1">Message</div>
                            <div class="p-3 rounded-3 bg-light border">
                                {{ $inquiry->message ?? 'Aucun message.' }}
                            </div>
                        </div>
                        @if($inquiry->inquiry_type === 'visit' || $inquiry->preferred_date || $inquiry->preferred_time)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Date souhaitée</div>
                                <div class="fw-medium">{{ $inquiry->preferred_date?->format('d/m/Y') ?? 'Non précisée' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Heure souhaitée</div>
                                <div class="fw-medium">{{ $inquiry->preferred_time ?? 'Non précisée' }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Prospect lié --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="ri-user-line me-2 text-primary"></i>Prospect lié</h5>
                    @if($inquiry->client)
                        <a href="{{ route('clients.show', $inquiry->client) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ri-user-search-line me-1"></i>Voir la fiche
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if($inquiry->client)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Nom</div>
                                <div class="fw-medium">{{ $inquiry->client->full_name }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Téléphone</div>
                                <div class="fw-medium">{{ $inquiry->client->phone }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Email</div>
                                <div class="fw-medium">{{ $inquiry->client->email ?? '—' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence client</div>
                                <div class="fw-medium">{{ $inquiry->client->reference ?? '—' }}</div>
                            </div>
                        </div>
                    @else
                        <p class="text-muted mb-0">Aucun prospect lié.</p>
                    @endif
                </div>
            </div>

            {{-- Bien / Projet concerné --}}
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-building-line me-2 text-primary"></i>Projet / Bien concerné</h5>
                </div>
                <div class="card-body">
                    @if($inquiry->property)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Bien</div>
                                <div class="fw-medium">{{ $inquiry->property->title }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence</div>
                                <div class="fw-medium">{{ $inquiry->property->reference }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Prix</div>
                                <div class="fw-medium">{{ number_format($inquiry->property->price, 0, ',', ' ') }} DH</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Surface</div>
                                <div class="fw-medium">{{ $inquiry->property->surface ? number_format($inquiry->property->surface, 2, ',', ' ') . ' m²' : '—' }}</div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('public.properties.show', $inquiry->property->reference) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ri-external-link-line me-1"></i>Voir sur le portail
                            </a>
                        </div>
                    @elseif($inquiry->project)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Projet</div>
                                <div class="fw-medium">{{ $inquiry->project->label }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence</div>
                                <div class="fw-medium">{{ $inquiry->project->reference }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Ville</div>
                                <div class="fw-medium">{{ $inquiry->project->city ?? '—' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Adresse</div>
                                <div class="fw-medium">{{ $inquiry->project->address ?? '—' }}</div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('public.projects.show', $inquiry->project->reference) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ri-external-link-line me-1"></i>Voir sur le portail
                            </a>
                        </div>
                    @else
                        <p class="text-muted mb-0">Aucun projet ou bien associé.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Gestion de la demande --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-settings-3-line me-2 text-primary"></i>Gestion</h5>
                </div>
                <div class="card-body">

                    {{-- Affectation (admin/super admin uniquement, statut new) --}}
                    @can('update', $inquiry)
                    @if($inquiry->isNew() && $isAdmin)
                        <form action="{{ route('inquiries.assign', $inquiry) }}" method="POST" class="mb-4">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small text-muted">Affecter à un commercial</label>
                                <select name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror" required>
                                    <option value="">Choisir un commercial</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ old('assigned_to') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ri-user-add-line me-1"></i>Affecter
                            </button>
                        </form>
                    @endif
                    @endcan

                    {{-- Actions commerciales (commercial assigné ou admin) --}}
                    @can('update', $inquiry)
                    @if($canManage)
                        <div class="d-grid gap-2 mb-4">
                            @if($inquiry->isVisit())
                                {{-- Actions RDV --}}
                                @if($inquiry->canBeProcessed())
                                    <form action="{{ route('inquiries.confirm', $inquiry) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100"
                                                onclick="return confirm('Confirmer ce rendez-vous ? Un rendez-vous sera créé automatiquement.')">
                                            <i class="ri-calendar-check-line me-1"></i>Confirmer le rendez-vous
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#proposeDateModal">
                                        <i class="ri-calendar-schedule-line me-1"></i>Proposer une autre date
                                    </button>
                                @endif

                                @if($inquiry->canBeCancelled())
                                    <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                        <i class="ri-close-circle-line me-1"></i>Annuler / Refuser
                                    </button>
                                @endif

                            @elseif($inquiry->isCommunication())
                                {{-- Actions contact / info --}}
                                @if($inquiry->canBeCommunicated())
                                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#respondEmailModal">
                                        <i class="ri-mail-send-line me-1"></i>Répondre par email
                                    </button>

                                    <button type="button" class="btn btn-info w-100 text-white" data-bs-toggle="modal" data-bs-target="#callModal">
                                        <i class="ri-phone-line me-1"></i>Appeler
                                    </button>

                                    <form action="{{ route('inquiries.markProcessed', $inquiry) }}" method="POST" x-data="{ showNotes: false }">
                                        @csrf
                                        <div class="mb-2">
                                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Notes du traitement (optionnel)"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="ri-check-line me-1"></i>Marquer comme traité
                                        </button>
                                    </form>
                                @endif

                                @if($inquiry->canBeClosed())
                                    <form action="{{ route('inquiries.close', $inquiry) }}" method="POST">
                                        @csrf
                                        <div class="mb-2">
                                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Motif de fermeture (optionnel)"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-outline-secondary w-100">
                                            <i class="ri-lock-line me-1"></i>Fermer la demande
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endif
                    @endcan

                    @can('transactions.create')
                        @if($inquiry->isAcquisition() && $inquiry->property_id && $inquiry->client_id)
                            <div class="mb-4">
                                <a href="{{ route('transactions.create', ['client_id' => $inquiry->client_id, 'property_id' => $inquiry->property_id]) }}" class="btn btn-outline-success w-100">
                                    <i class="ri-exchange-dollar-line me-1"></i>Créer la transaction CRM
                                </a>
                            </div>
                        @endif
                    @endcan

                    {{-- État : traité / fermé pour contact/info --}}
                    @if($inquiry->isProcessed() || $inquiry->isClosed())
                        <div class="alert {{ $inquiry->isClosed() ? 'alert-secondary' : 'alert-success' }} mb-4">
                            <h6 class="alert-heading">
                                <i class="{{ $inquiry->isClosed() ? 'ri-lock-line' : 'ri-check-line' }} me-1"></i>
                                {{ $inquiry->isClosed() ? 'Demande fermée' : 'Demande traitée' }}
                            </h6>
                            <hr class="my-2">
                            <div class="small mb-1">{{ $inquiry->processed_at?->format('d/m/Y H:i') ?? '—' }}</div>
                        </div>
                    @endif

                    {{-- État : proposition en attente --}}
                    @if($inquiry->isRescheduleRequested())
                        <div class="alert alert-warning mb-4">
                            <h6 class="alert-heading"><i class="ri-time-line me-1"></i>Proposition envoyée au client</h6>
                            <hr class="my-2">
                            <div class="small mb-1"><strong>Nouvelle date proposée :</strong> {{ $inquiry->proposed_date?->format('d/m/Y') }}</div>
                            <div class="small mb-1"><strong>Nouvelle heure proposée :</strong> {{ $inquiry->proposed_time ? substr($inquiry->proposed_time, 0, 5) : '—' }}</div>
                            @if($inquiry->proposed_message)
                                <div class="small mb-1"><strong>Message :</strong> {{ $inquiry->proposed_message }}</div>
                            @endif
                        </div>
                    @endif

                    {{-- État : converti --}}
                    @if($inquiry->isConverted())
                        <div class="alert alert-success mb-4">
                            <h6 class="alert-heading"><i class="ri-check-line me-1"></i>Rendez-vous confirmé</h6>
                            <hr class="my-2">
                            <div class="small mb-1">Un rendez-vous a été créé à partir de cette demande.</div>
                            @php
                                $appointment = $inquiry->client?->appointments()
                                    ->where('property_id', $inquiry->property_id)
                                    ->where('appointment_date', $inquiry->preferred_date)
                                    ->latest()
                                    ->first();
                            @endphp
                            @if($appointment)
                                <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-outline-success w-100">
                                    <i class="ri-eye-line me-1"></i>Voir le rendez-vous
                                </a>
                            @endif
                        </div>
                    @endif

                    {{-- État : annulé --}}
                    @if($inquiry->isCancelled())
                        <div class="alert alert-danger mb-4">
                            <h6 class="alert-heading"><i class="ri-close-circle-line me-1"></i>Demande annulée</h6>
                            <hr class="my-2">
                            @if($inquiry->cancellation_reason)
                                <div class="small"><strong>Motif :</strong> {{ $inquiry->cancellation_reason }}</div>
                            @endif
                        </div>
                    @endif

                    {{-- Administration avancée : statut et notes (admin) --}}
                    @can('update', $inquiry)
                    @if($isAdmin)
                        <hr class="my-4">
                        <form action="{{ route('inquiries.update', $inquiry) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label small text-muted">Statut manuel</label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    @foreach($statuses as $key => $label)
                                        <option value="{{ $key }}" {{ old('status', $inquiry->status) == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small text-muted">Notes internes</label>
                                <textarea name="notes" rows="4" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $inquiry->notes) }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="ri-save-line me-1"></i>Enregistrer les modifications
                            </button>
                        </form>
                    @endif
                    @endcan

                    @can('inquiries.delete')
                        <hr class="my-4">
                        <form action="{{ route('inquiries.destroy', $inquiry) }}" method="POST" onsubmit="return confirm('Supprimer cette demande ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="ri-delete-bin-line me-1"></i>Supprimer la demande
                            </button>
                        </form>
                    @endcan
                </div>
            </div>

            {{-- Historique --}}
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-history-line me-2 text-primary"></i>Historique</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-3 mb-3">
                        <div class="flex-shrink-0 mt-1" style="width:10px;height:10px;border-radius:50%;background:{{ $statusColor }};"></div>
                        <div>
                            <div class="small fw-medium">Demande créée</div>
                            <div class="small text-muted">{{ $inquiry->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                    </div>

                    @php
                        $activityLabels = [
                            'assigned' => 'Affectation à un commercial',
                            'confirmed' => 'Rendez-vous confirmé',
                            'proposed_date' => 'Nouvelle date proposée',
                            'cancelled' => 'Demande annulée',
                            'marked_processed' => 'Marqué comme traité',
                            'closed' => 'Demande fermée',
                            'responded_email' => 'Réponse envoyée par email',
                            'called' => 'Appel téléphonique enregistré',
                        ];
                        $activityColors = [
                            'assigned' => '#0D6EFD',
                            'confirmed' => '#059669',
                            'proposed_date' => '#F59E0B',
                            'cancelled' => '#DC2626',
                            'marked_processed' => '#10B981',
                            'closed' => '#64748B',
                            'responded_email' => '#2563EB',
                            'called' => '#0891B2',
                        ];
                    @endphp

                    @forelse($inquiry->activities as $activity)
                        <div class="d-flex gap-3 mb-3">
                            <div class="flex-shrink-0 mt-1" style="width:10px;height:10px;border-radius:50%;background:{{ $activityColors[$activity->action] ?? '#64748B' }};"></div>
                            <div class="flex-grow-1">
                                <div class="small fw-medium">{{ $activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</div>
                                <div class="small text-muted">{{ $activity->created_at->format('d/m/Y H:i') }}</div>
                                @if($activity->user)
                                    <div class="small text-muted">Par {{ $activity->user->name }}</div>
                                @endif
                                @if($activity->notes)
                                    <div class="small mt-1 p-2 rounded-2 bg-light border">{{ $activity->notes }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune action enregistrée.</p>
                    @endforelse
                </div>
            </div>

            {{-- Notes internes --}}
            <div class="card border-0 shadow-sm mt-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    @include('components.notes-section', ['noteable' => $inquiry, 'type' => 'inquiry'])
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal : Proposer une autre date --}}
@can('update', $inquiry)
@if($inquiry->canBeProcessed() && $canManage)
<div class="modal fade" id="proposeDateModal" tabindex="-1" aria-labelledby="proposeDateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.proposeDate', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="proposeDateModalLabel">Proposer une autre date</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nouvelle date</label>
                        <input type="date" name="proposed_date" class="form-control @error('proposed_date') is-invalid @enderror" required min="{{ now()->format('Y-m-d') }}">
                        @error('proposed_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouvelle heure</label>
                        <input type="time" name="proposed_time" class="form-control @error('proposed_time') is-invalid @enderror" required>
                        @error('proposed_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message pour le client</label>
                        <textarea name="proposed_message" rows="3" class="form-control @error('proposed_message') is-invalid @enderror" placeholder="Le créneau initial n'est malheureusement pas disponible..."></textarea>
                        @error('proposed_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Envoyer la proposition</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

{{-- Modal : Annuler / Refuser --}}
@can('update', $inquiry)
@if($inquiry->canBeCancelled() && $canManage)
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.cancel', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Annuler / Refuser la demande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Motif</label>
                        <textarea name="cancellation_reason" rows="3" class="form-control @error('cancellation_reason') is-invalid @enderror" required placeholder="Créneau indisponible..."></textarea>
                        @error('cancellation_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Retour</button>
                    <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan
{{-- Modal : Répondre par email --}}
@can('update', $inquiry)
@if($inquiry->canBeCommunicated() && $canManage)
<div class="modal fade" id="respondEmailModal" tabindex="-1" aria-labelledby="respondEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('inquiries.respondEmail', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="respondEmailModalLabel">Répondre par email à {{ $inquiry->client?->full_name ?? 'le client' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Destinataire</label>
                        <input type="text" class="form-control" value="{{ $inquiry->client?->email ?? '—' }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Objet</label>
                        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" required value="Re: {{ $inquiry->subject ?? 'Votre demande' }}">
                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" rows="6" class="form-control @error('message') is-invalid @enderror" required placeholder="Bonjour, merci pour votre demande..."></textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

{{-- Modal : Appeler --}}
@can('update', $inquiry)
@if($inquiry->canBeCommunicated() && $canManage)
<div class="modal fade" id="callModal" tabindex="-1" aria-labelledby="callModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.call', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="callModalLabel">Appeler {{ $inquiry->client?->full_name ?? 'le client' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Numéro</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="{{ $inquiry->client?->phone ?? '—' }}" disabled>
                            @if($inquiry->client?->phone)
                                <a href="tel:{{ $inquiry->client->phone }}" class="btn btn-outline-primary">
                                    <i class="ri-phone-line"></i>Appeler
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes de l'appel</label>
                        <textarea name="notes" rows="3" class="form-control" placeholder="Résumé de l'échange..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info text-white">Enregistrer l'appel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

@endsection
