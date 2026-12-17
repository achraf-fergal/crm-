@extends('public.layouts.app')

@section('title', 'Acheter / Réserver un bien')

@section('content')

@php
    $nameParts = preg_split('/\s+/', trim((string) $user->name), 2);

    $firstName = old(
        'first_name',
        $client?->first_name ?? ($nameParts[0] ?? '')
    );

    $lastName = old(
        'last_name',
        $client?->last_name ?? ($nameParts[1] ?? '')
    );

    $phone = old('phone', $client?->phone ?? $user->phone ?? '');
    $secondaryPhone = old('secondary_phone', '');
    $city = old('city', $client?->city ?? '');
    $address = old('address', $client?->address ?? '');
    $country = old('country_of_residence', 'Maroc');
    $language = old('communication_language', 'fr');

    $budget = old(
        'estimated_budget',
        $client?->budget ?? ''
    );

    $coverUrl = $property->coverImage?->url ?? null;

    $projectName = data_get($project, 'label')
        ?: data_get($project, 'name')
        ?: $project->reference;

    $propertyType = data_get($property, 'propertyType.name')
        ?: data_get($property, 'propertyType.label');

    $acquisitionType = old('acquisition_type', request('type', 'purchase'));
    if (! in_array($acquisitionType, ['purchase', 'reservation'], true)) {
        $acquisitionType = 'purchase';
    }

    $financingMode = old('financing_mode', 'undecided');
    $buyerType = old('buyer_type', 'individual');

    $acquisitionAction = $connectionScoped
        ? route('public.maquette.connection.acquisition-request.store', [
            'connectionPublicId' => $connection->public_id,
            'apartmentId' => $apartmentId,
        ])
        : route('public.acquisition-requests.store-by-reference', [
            'reference' => $property->reference,
            'project' => $project->reference,
        ]);
@endphp

<style>
.acquisition-page {
    padding: 2.5rem 0 5rem;
}

.acquisition-page .page-heading {
    margin-bottom: 2rem;
}

.acquisition-page .section-label {
    color: var(--gold);
    font-family: var(--font-display);
    font-style: italic;
    font-size: 1.1rem;
}

.acquisition-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.8rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
}

.acquisition-card-title {
    font-family: var(--font-display);
    font-size: 1.25rem;
    color: var(--navy);
    margin-bottom: 0.35rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.acquisition-card-subtitle {
    color: var(--text-muted);
    font-size: 0.85rem;
    margin-bottom: 1.3rem;
}

.acquisition-field {
    margin-bottom: 1.15rem;
}

.acquisition-field label {
    font-weight: 600;
    font-size: .84rem;
    margin-bottom: .4rem;
    color: var(--navy);
    display: block;
}

.acquisition-field .form-control,
.acquisition-field .form-select {
    min-height: 45px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: .65rem .85rem;
    font-size: .9rem;
}

.acquisition-field .form-control:focus,
.acquisition-field .form-select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(201,164,92,.13);
}

.required-star {
    color: #dc3545;
}

.property-summary {
    position: sticky;
    top: 95px;
}

.property-summary-image {
    height: 220px;
    overflow: hidden;
    border-radius: var(--radius-lg);
    background: var(--ivory);
    margin-bottom: 1.2rem;
}

.property-summary-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.property-placeholder {
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: var(--text-muted);
    font-size: 3rem;
}

.property-reference {
    display: inline-block;
    background: var(--ivory);
    color: var(--navy);
    padding: .35rem .7rem;
    border-radius: 4px;
    font-size: .78rem;
    font-weight: 700;
}

.property-feature {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding: .6rem 0;
    border-bottom: 1px solid var(--border);
    font-size: .86rem;
}

.property-feature:last-child {
    border-bottom: none;
}

.property-feature span {
    color: var(--text-muted);
}

.property-feature strong {
    color: var(--navy);
    text-align: right;
}

.acquisition-choice {
    display: block;
    height: 100%;
    cursor: pointer;
}

.acquisition-choice input {
    position: absolute;
    opacity: 0;
}

.choice-content {
    height: 100%;
    border: 2px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.3rem;
    transition: var(--transition);
    background: #fff;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.acquisition-choice input:checked + .choice-content {
    border-color: var(--gold);
    background: #FCFAF5;
    box-shadow: 0 4px 14px rgba(201,164,92,.18);
}

.choice-content i {
    color: var(--gold);
    font-size: 2rem;
    margin-bottom: .6rem;
}

.choice-content strong {
    display: block;
    color: var(--navy);
    font-size: 1.05rem;
    margin-bottom: .25rem;
}

.choice-content small {
    color: var(--text-muted);
    font-size: .82rem;
    line-height: 1.45;
}

.acquisition-subsection {
    padding: 1.2rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: #FCFBF8;
    margin-top: 1rem;
}

.acquisition-submit {
    width: 100%;
    justify-content: center;
    min-height: 52px;
    font-size: 1rem;
    font-weight: 600;
    letter-spacing: .02em;
}

.acquisition-note {
    color: var(--text-muted);
    font-size: .82rem;
    line-height: 1.6;
}

.info-banner {
    background: #F4F8F6;
    border: 1px solid #D5E7DF;
    border-radius: var(--radius);
    padding: .9rem 1.1rem;
    font-size: .84rem;
    color: #1F4739;
}

@media(max-width:991px) {
    .property-summary {
        position: static;
    }
}

@media(max-width:575px) {
    .acquisition-page {
        padding: 1.5rem 0 3rem;
    }

    .acquisition-card {
        padding: 1.2rem;
    }
}
</style>

<div class="acquisition-page">
    <div class="container">

        {{-- PAGE HEADER --}}
        <div class="page-heading">
            <a href="{{ route('public.properties.show', array_filter(['reference' => $property->reference, 'connection' => ($connection ?? $property->maquetteApiConnection)?->public_id, 'project' => ($connection ?? $property->maquetteApiConnection) ? null : $project->reference])) }}" class="btn btn-sm btn-outline-secondary mb-3">
                <i class="ri-arrow-left-line me-1"></i>Retour à la fiche du bien
            </a>
            <div class="section-label">Votre projet immobilier</div>
            <h1 class="section-title">Demande d'acquisition ou de réservation</h1>
            <p class="section-lead">
                Remplissez les informations ci-dessous pour que nos conseillers commerciaux étudient votre dossier et vous accompagnent jusqu'à la concrétisation de votre projet.
            </p>
        </div>

        <div class="row g-4">

            {{-- PROPERTY SUMMARY (STICKY SIDEBAR) --}}
            <div class="col-lg-4">
                <div class="acquisition-card property-summary">
                    <div class="acquisition-card-title">
                        <i class="ri-building-line text-gold"></i>
                        <span>Votre appartement sélectionné</span>
                    </div>

                    <div class="property-summary-image mt-3">
                        @if($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ $property->title }}">
                        @else
                            <div class="property-placeholder">
                                <i class="ri-building-2-line"></i>
                            </div>
                        @endif
                    </div>

                    <span class="property-reference">{{ $property->reference }}</span>

                    <h3 class="h5 mt-2 mb-1 text-navy">{{ $property->title }}</h3>

                    <p class="text-muted-custom small mb-3">
                        <i class="ri-map-pin-line me-1"></i>
                        {{ $projectName }}
                        @if(data_get($project, 'city'))
                            — {{ data_get($project, 'city') }}
                        @endif
                    </p>

                    <div class="property-feature">
                        <span>Projet</span>
                        <strong>{{ $project->reference }}</strong>
                    </div>

                    @if($propertyType)
                        <div class="property-feature">
                            <span>Type de bien</span>
                            <strong>{{ $propertyType }}</strong>
                        </div>
                    @endif

                    @if($property->surface)
                        <div class="property-feature">
                            <span>Surface habitable</span>
                            <strong>{{ number_format((float) $property->surface, 2, ',', ' ') }} m²</strong>
                        </div>
                    @endif

                    @if(isset($maquetteData['floor']))
                        <div class="property-feature">
                            <span>Étage</span>
                            <strong>{{ $maquetteData['floor'] }}</strong>
                        </div>
                    @endif

                    @if(isset($maquetteData['bedrooms']))
                        <div class="property-feature">
                            <span>Chambres</span>
                            <strong>{{ $maquetteData['bedrooms'] }}</strong>
                        </div>
                    @endif

                    @if(isset($maquetteData['bathrooms']))
                        <div class="property-feature">
                            <span>Salles de bain</span>
                            <strong>{{ $maquetteData['bathrooms'] }}</strong>
                        </div>
                    @endif

                    @if(isset($maquetteData['orientation']))
                        <div class="property-feature">
                            <span>Orientation</span>
                            <strong>{{ $maquetteData['orientation'] }}</strong>
                        </div>
                    @endif

                    @if(!empty($maquetteData['element_id']))
                        <div class="property-feature">
                            <span>BIM Element</span>
                            <strong>{{ $maquetteData['element_id'] }}</strong>
                        </div>
                    @endif

                    <div class="mt-4 pt-3 border-top">
                        <small class="text-muted-custom d-block mb-1">Prix de vente affiché</small>
                        <div class="detail-price">
                            @if($property->price !== null)
                                {{ number_format((float) $property->price, 0, ',', ' ') }} MAD
                            @else
                                Prix sur demande
                            @endif
                        </div>
                    </div>

                    <div class="alert alert-light border small mt-3 mb-0">
                        <i class="ri-shield-check-line me-1 text-success"></i>
                        Informations vérifiées par le CRM et la Maquette 3D.
                    </div>
                </div>
            </div>

            {{-- ACQUISITION FORM --}}
            <div class="col-lg-8">
<form id="acquisitionForm" method="POST" action="{{ $acquisitionAction }}" enctype="multipart/form-data">
@csrf

                    {{-- 01. TYPE DE DÉMARCHE --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">1</span>
                            Votre démarche
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Choisissez la démarche adaptée à l'avancement de votre réflexion.
                        </p>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="acquisition-choice position-relative">
                                    <input
                                        type="radio"
                                        name="acquisition_type"
                                        id="typePurchase"
                                        value="purchase"
                                        {{ $acquisitionType === 'purchase' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="choice-content">
                                        <i class="ri-home-heart-line"></i>
                                        <strong>Acheter ce bien</strong>
                                        <small>
                                            Vous êtes décidé à acquérir cet appartement et souhaitez finaliser le plan de financement et l'offre d'achat.
                                        </small>
                                    </span>
                                </label>
                            </div>

                            <div class="col-md-6">
                                <label class="acquisition-choice position-relative">
                                    <input
                                        type="radio"
                                        name="acquisition_type"
                                        id="typeReservation"
                                        value="reservation"
                                        {{ $acquisitionType === 'reservation' ? 'checked' : '' }}
                                        required
                                    >
                                    <span class="choice-content">
                                        <i class="ri-bookmark-line"></i>
                                        <strong>Réserver ce bien</strong>
                                        <small>
                                            Vous souhaitez poser une option de réservation prioritaire et recevoir les modalités contractuelles.
                                        </small>
                                    </span>
                                </label>
                            </div>
                        </div>

                        @error('acquisition_type')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </section>

                    {{-- 02. INFORMATIONS PERSONNELLES (COMMUNES) --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">2</span>
                            Vos informations personnelles
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Ces coordonnées permettront à votre conseiller commercial de prendre contact avec vous.
                        </p>

                        <div class="row">
                            <div class="col-md-6 acquisition-field">
                                <label for="firstName">Prénom <span class="required-star">*</span></label>
                                <input
                                    type="text"
                                    name="first_name"
                                    id="firstName"
                                    class="form-control @error('first_name') is-invalid @enderror"
                                    value="{{ $firstName }}"
                                    maxlength="100"
                                    required
                                >
                                @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="lastName">Nom <span class="required-star">*</span></label>
                                <input
                                    type="text"
                                    name="last_name"
                                    id="lastName"
                                    class="form-control @error('last_name') is-invalid @enderror"
                                    value="{{ $lastName }}"
                                    maxlength="100"
                                    required
                                >
                                @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="phone">Téléphone principal <span class="required-star">*</span></label>
                                <input
                                    type="tel"
                                    name="phone"
                                    id="phone"
                                    class="form-control @error('phone') is-invalid @enderror"
                                    value="{{ $phone }}"
                                    maxlength="30"
                                    placeholder="+212 6..."
                                    required
                                >
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="secondaryPhone">Téléphone secondaire <span class="text-muted-custom small">(Optionnel)</span></label>
                                <input
                                    type="tel"
                                    name="secondary_phone"
                                    id="secondaryPhone"
                                    class="form-control @error('secondary_phone') is-invalid @enderror"
                                    value="{{ $secondaryPhone }}"
                                    maxlength="30"
                                    placeholder="+212 ..."
                                >
                                @error('secondary_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label>Adresse e-mail du compte</label>
                                <input
                                    type="email"
                                    class="form-control bg-light"
                                    value="{{ $user->email }}"
                                    readonly
                                >
                                <small class="text-muted-custom">Authentifié avec votre compte CRM.</small>
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="communicationLanguage">Langue de communication souhaitée</label>
                                <select name="communication_language" id="communicationLanguage" class="form-select">
                                    <option value="fr" @selected($language === 'fr')>Français</option>
                                    <option value="ar" @selected($language === 'ar')>العربية</option>
                                    <option value="en" @selected($language === 'en')>English</option>
                                </select>
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="country">Pays de résidence</label>
                                <input
                                    type="text"
                                    name="country_of_residence"
                                    id="country"
                                    class="form-control @error('country_of_residence') is-invalid @enderror"
                                    value="{{ $country }}"
                                    maxlength="100"
                                >
                                @error('country_of_residence')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="city">Ville</label>
                                <input
                                    type="text"
                                    name="city"
                                    id="city"
                                    class="form-control @error('city') is-invalid @enderror"
                                    value="{{ $city }}"
                                    maxlength="100"
                                >
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 acquisition-field mb-0">
                                <label for="address">Adresse postale complète</label>
                                <input
                                    type="text"
                                    name="address"
                                    id="address"
                                    class="form-control @error('address') is-invalid @enderror"
                                    value="{{ $address }}"
                                    maxlength="500"
                                    placeholder="Numéro, rue, quartier..."
                                >
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- CIN / CNI --}}
                            <div class="col-12 mt-3">
                                <hr class="my-2">
                                <h3 class="h6 text-navy mb-3"><i class="ri-id-card-line me-1 text-gold"></i>Pièce d'identité (CIN / CNI)</h3>
                            </div>

                            <div class="col-md-4 acquisition-field">
                                <label for="cinNumber">Numéro CIN / CNI <span class="required-star">*</span></label>
                                <input
                                    type="text"
                                    name="cin_number"
                                    id="cinNumber"
                                    class="form-control text-uppercase @error('cin_number') is-invalid @enderror"
                                    value="{{ old('cin_number') }}"
                                    maxlength="30"
                                    placeholder="Ex : AB123456"
                                    required
                                    style="text-transform:uppercase"
                                >
                                @error('cin_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 acquisition-field">
                                <label for="cinRecto">Face avant — Recto <span class="required-star">*</span></label>
                                <input
                                    type="file"
                                    name="cin_recto"
                                    id="cinRecto"
                                    class="form-control @error('cin_recto') is-invalid @enderror"
                                    accept="image/jpeg,image/png,image/jpg,application/pdf"
                                    required
                                >
                                <small class="text-muted-custom">JPEG, PNG ou PDF – max 5 Mo</small>
                                @error('cin_recto')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 acquisition-field">
                                <label for="cinVerso">Face arrière — Verso <span class="required-star">*</span></label>
                                <input
                                    type="file"
                                    name="cin_verso"
                                    id="cinVerso"
                                    class="form-control @error('cin_verso') is-invalid @enderror"
                                    accept="image/jpeg,image/png,image/jpg,application/pdf"
                                    required
                                >
                                <small class="text-muted-custom">JPEG, PNG ou PDF – max 5 Mo</small>
                                @error('cin_verso')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- 03. PROFIL DE L'ACQUÉREUR --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">3</span>
                            Profil de l'acquéreur
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Précisez si l'acquisition est effectuée à titre personnel ou au nom d'une personne morale.
                        </p>

                        <div class="acquisition-field">
                            <label for="buyerType">
                                Vous faites cette démarche en tant que <span class="required-star">*</span>
                            </label>
                            <select name="buyer_type" id="buyerType" class="form-select" required>
                                <option value="individual" {{ $buyerType === 'individual' ? 'selected' : '' }}>
                                    Particulier (Personne physique)
                                </option>
                                <option value="company" {{ $buyerType === 'company' ? 'selected' : '' }}>
                                    Société / Entreprise (Personne morale)
                                </option>
                            </select>
                        </div>

                        <div id="companyFields" class="acquisition-subsection" style="{{ $buyerType === 'company' ? '' : 'display:none' }}">
                            <h3 class="h6 mb-3 text-navy"><i class="ri-building-4-line me-1 text-gold"></i>Informations de la société</h3>
                            <div class="row">
                                <div class="col-md-6 acquisition-field">
                                    <label for="companyName">Raison sociale <span class="required-star">*</span></label>
                                    <input
                                        type="text"
                                        name="company_name"
                                        id="companyName"
                                        class="form-control @error('company_name') is-invalid @enderror"
                                        value="{{ old('company_name') }}"
                                        maxlength="190"
                                    >
                                    @error('company_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="repName">Nom du représentant légal <span class="required-star">*</span></label>
                                    <input
                                        type="text"
                                        name="representative_name"
                                        id="repName"
                                        class="form-control @error('representative_name') is-invalid @enderror"
                                        value="{{ old('representative_name') }}"
                                        maxlength="190"
                                    >
                                    @error('representative_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 acquisition-field mb-0">
                                    <label for="repFunc">Fonction du représentant</label>
                                    <input
                                        type="text"
                                        name="representative_function"
                                        id="repFunc"
                                        class="form-control @error('representative_function') is-invalid @enderror"
                                        value="{{ old('representative_function') }}"
                                        maxlength="100"
                                        placeholder="Ex: Gérant, Directeur Général..."
                                    >
                                    @error('representative_function')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 04. FINANCEMENT --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">4</span>
                            Financement de votre acquisition
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Indiquez le mode de financement envisagé (en Dirhams Marocains - MAD).
                        </p>

                        <div class="acquisition-field">
                            <label for="financingMode">Mode de financement <span class="required-star">*</span></label>
                            <select name="financing_mode" id="financingMode" class="form-select" required>
                                <option value="undecided" {{ $financingMode === 'undecided' ? 'selected' : '' }}>
                                    Pas encore décidé / En cours de réflexion
                                </option>
                                <option value="cash" {{ $financingMode === 'cash' ? 'selected' : '' }}>
                                    Comptant (Fonds propres)
                                </option>
                                <option value="bank_credit" {{ $financingMode === 'bank_credit' ? 'selected' : '' }}>
                                    Crédit bancaire
                                </option>
                                <option value="mixed" {{ $financingMode === 'mixed' ? 'selected' : '' }}>
                                    Financement mixte (Apport + Crédit)
                                </option>
                                <option value="cheque" {{ $financingMode === 'cheque' ? 'selected' : '' }}>
                                    Paiement par chèque (bancaire / certifié)
                                </option>
                            </select>
                        </div>

                        <div id="financingFields" class="acquisition-subsection" style="{{ in_array($financingMode, ['bank_credit', 'mixed'], true) ? '' : 'display:none' }}">
                            <div class="row">
                                <div class="col-md-6 acquisition-field">
                                    <label for="bankName">Banque envisagée</label>
                                    <input
                                        type="text"
                                        name="bank_name"
                                        id="bankName"
                                        class="form-control @error('bank_name') is-invalid @enderror"
                                        value="{{ old('bank_name') }}"
                                        maxlength="190"
                                        placeholder="Ex: Attijariwafa, BCP, BMCE..."
                                    >
                                    @error('bank_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="financingStatus">État d'avancement du financement <span class="required-star">*</span></label>
                                    <select name="financing_status" id="financingStatus" class="form-select @error('financing_status') is-invalid @enderror">
                                        <option value="">Sélectionner</option>
                                        <option value="not_started" @selected(old('financing_status') === 'not_started')>Non commencé</option>
                                        <option value="in_progress" @selected(old('financing_status') === 'in_progress')>Démarches en cours</option>
                                        <option value="pre_approved" @selected(old('financing_status') === 'pre_approved')>Pré-accord obtenu</option>
                                        <option value="approved" @selected(old('financing_status') === 'approved')>Accord définitif obtenu</option>
                                    </select>
                                    @error('financing_status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="personalContribution">Apport personnel estimé (MAD)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="personal_contribution"
                                        id="personalContribution"
                                        class="form-control @error('personal_contribution') is-invalid @enderror"
                                        value="{{ old('personal_contribution') }}"
                                        placeholder="0.00"
                                    >
                                    @error('personal_contribution')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field mb-0">
                                    <label for="estimatedCredit">Montant du crédit estimé (MAD)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="estimated_credit"
                                        id="estimatedCredit"
                                        class="form-control @error('estimated_credit') is-invalid @enderror"
                                        value="{{ old('estimated_credit') }}"
                                        placeholder="0.00"
                                    >
                                    @error('estimated_credit')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="acquisition-field mt-3 mb-0">
                            <label for="estimatedBudget">Budget global estimé pour cette opération (MAD)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="estimated_budget"
                                id="estimatedBudget"
                                class="form-control @error('estimated_budget') is-invalid @enderror"
                                value="{{ $budget }}"
                                placeholder="Montant en Dirhams (MAD)"
                            >
                            <small class="text-muted-custom">Facultatif : aide votre conseiller à vérifier l'adéquation avec le bien.</small>
                            @error('estimated_budget')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        {{-- Champ chèque (si financing_mode = cheque) --}}
                        <div id="chequeFields" class="acquisition-subsection mt-3" style="display:none">
                            <h3 class="h6 mb-3 text-navy"><i class="ri-bank-card-line me-1 text-gold"></i>Informations du chèque</h3>
                            <div class="row">
                                <div class="col-md-6 acquisition-field">
                                    <label for="chequeNumber">Numéro de chèque</label>
                                    <input
                                        type="text"
                                        name="cheque_number"
                                        id="chequeNumber"
                                        class="form-control cheque-input @error('cheque_number') is-invalid @enderror"
                                        value="{{ old('cheque_number') }}"
                                        maxlength="50"
                                        placeholder="Ex : 0012345"
                                        disabled
                                    >
                                    @error('cheque_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="chequeBank">Banque émettrice</label>
                                    <input
                                        type="text"
                                        name="cheque_bank"
                                        id="chequeBank"
                                        class="form-control cheque-input @error('cheque_bank') is-invalid @enderror"
                                        value="{{ old('cheque_bank') }}"
                                        maxlength="190"
                                        placeholder="Ex : Attijariwafa, CIH, BCP..."
                                        disabled
                                    >
                                    @error('cheque_bank')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 acquisition-field mb-0">
                                    <label for="chequeImage">Photo / Scan du chèque <span class="required-star">*</span></label>
                                    <input
                                        type="file"
                                        name="cheque_image"
                                        id="chequeImage"
                                        class="form-control cheque-input @error('cheque_image') is-invalid @enderror"
                                        accept="image/jpeg,image/png,image/jpg,application/pdf"
                                        disabled
                                    >
                                    <small class="text-muted-custom">JPEG, PNG ou PDF – max 5 Mo</small>
                                    @error('cheque_image')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 05-A. SECTION SPÉCIFIQUE ACHAT (ACHETER) --}}
                    <section class="acquisition-card" id="purchaseSection" style="{{ $acquisitionType === 'purchase' ? '' : 'display:none' }}">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">5</span>
                            Votre projet d'achat
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Détaillez vos intentions d'achat afin de préparer l'offre d'acquisition.
                        </p>

                        <div class="row">
                            <div class="col-md-6 acquisition-field">
                                <label for="purchasePurpose">Objectif de l'achat <span class="required-star">*</span></label>
                                <select name="purchase_purpose" id="purchasePurpose" class="form-select purchase-input">
                                    <option value="">Sélectionner un objectif</option>
                                    <option value="primary_residence" @selected(old('purchase_purpose') === 'primary_residence')>Résidence principale</option>
                                    <option value="secondary_residence" @selected(old('purchase_purpose') === 'secondary_residence')>Résidence secondaire</option>
                                    <option value="rental_investment" @selected(old('purchase_purpose') === 'rental_investment')>Investissement locatif</option>
                                    <option value="professional_investment" @selected(old('purchase_purpose') === 'professional_investment')>Usage professionnel</option>
                                    <option value="other" @selected(old('purchase_purpose') === 'other')>Autre objectif</option>
                                </select>
                                @error('purchase_purpose')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field" id="purchasePurposeOtherContainer" style="{{ old('purchase_purpose') === 'other' ? '' : 'display:none' }}">
                                <label for="purchasePurposeOther">Précisez l'objectif <span class="required-star">*</span></label>
                                <input
                                    type="text"
                                    name="purchase_purpose_other"
                                    id="purchasePurposeOther"
                                    class="form-control purchase-input"
                                    value="{{ old('purchase_purpose_other') }}"
                                    maxlength="190"
                                    placeholder="Ex: Projet familial..."
                                >
                                @error('purchase_purpose_other')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="purchaseTimeline">Délai envisagé de concrétisation <span class="required-star">*</span></label>
                                <select name="purchase_timeline" id="purchaseTimeline" class="form-select purchase-input">
                                    <option value="immediately" @selected(old('purchase_timeline', 'immediately') === 'immediately')>Immédiatement</option>
                                    <option value="within_1_month" @selected(old('purchase_timeline') === 'within_1_month')>Moins d'un mois</option>
                                    <option value="1_3_months" @selected(old('purchase_timeline') === '1_3_months')>Dans 1 à 3 mois</option>
                                    <option value="3_6_months" @selected(old('purchase_timeline') === '3_6_months')>Dans 3 à 6 mois</option>
                                    <option value="over_6_months" @selected(old('purchase_timeline') === 'over_6_months')>Plus de 6 mois</option>
                                    <option value="flexible" @selected(old('purchase_timeline') === 'flexible')>Flexible / Selon opportunité</option>
                                </select>
                                @error('purchase_timeline')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="propertyToSell">Avez-vous un bien immobilier à vendre au préalable ? <span class="required-star">*</span></label>
                                <select name="current_property_to_sell" id="propertyToSell" class="form-select purchase-input">
                                    <option value="no" @selected(old('current_property_to_sell', 'no') === 'no')>Non, aucun bien à vendre</option>
                                    <option value="yes" @selected(old('current_property_to_sell') === 'yes')>Oui, un bien doit être vendu</option>
                                    <option value="not_applicable" @selected(old('current_property_to_sell') === 'not_applicable')>Non applicable</option>
                                </select>
                                @error('current_property_to_sell')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="financingAssistance">Souhaitez-vous un accompagnement pour le crédit ? <span class="required-star">*</span></label>
                                <select name="needs_financing_assistance" id="financingAssistance" class="form-select purchase-input">
                                    <option value="no" @selected(old('needs_financing_assistance', 'no') === 'no')>Non, financement déjà maîtrisé</option>
                                    <option value="yes" @selected(old('needs_financing_assistance') === 'yes')>Oui, accompagnement souhaité</option>
                                </select>
                                @error('needs_financing_assistance')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field mb-0">
                                <label for="purchaseReadiness">Maturité de votre décision <span class="required-star">*</span></label>
                                <select name="purchase_readiness" id="purchaseReadiness" class="form-select purchase-input">
                                    <option value="ready_to_proceed" @selected(old('purchase_readiness', 'ready_to_proceed') === 'ready_to_proceed')>Prêt à concrétiser l'achat</option>
                                    <option value="financing_in_progress" @selected(old('purchase_readiness') === 'financing_in_progress')>Financement en cours d'étude</option>
                                    <option value="comparing_options" @selected(old('purchase_readiness') === 'comparing_options')>En phase de comparaison</option>
                                    <option value="needs_advice" @selected(old('purchase_readiness') === 'needs_advice')>Besoin de conseils préalables</option>
                                </select>
                                @error('purchase_readiness')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- 05-B. SECTION SPÉCIFIQUE RÉSERVATION (RÉSERVER) --}}
                    <section class="acquisition-card" id="reservationSection" style="{{ $acquisitionType === 'reservation' ? '' : 'display:none' }}">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">5</span>
                            Votre projet de réservation
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Posez une option de réservation prioritaire pour bloquer ce bien.
                        </p>

                        <div class="info-banner mb-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="ri-information-line fs-5"></i>
                                <strong>Modalités de réservation</strong>
                            </div>
                            <span>
                                Le montant officiel du dépôt de réservation et les conditions contractuelles vous seront communiqués directement par votre conseiller commercial. Aucun paiement ni signature de contrat n'est requis à ce stade préliminaire.
                            </span>
                        </div>

                        <div class="row">
                            <div class="col-md-6 acquisition-field">
                                <label for="resTimeline">Échéance souhaitée pour la réservation <span class="required-star">*</span></label>
                                <select name="reservation_timeline" id="resTimeline" class="form-select reservation-input">
                                    <option value="immediately" @selected(old('reservation_timeline', 'immediately') === 'immediately')>Immédiatement</option>
                                    <option value="within_7_days" @selected(old('reservation_timeline') === 'within_7_days')>Sous 7 jours</option>
                                    <option value="within_30_days" @selected(old('reservation_timeline') === 'within_30_days')>Sous 30 jours</option>
                                    <option value="later" @selected(old('reservation_timeline') === 'later')>Plus tard</option>
                                    <option value="not_decided" @selected(old('reservation_timeline') === 'not_decided')>Pas encore fixé</option>
                                </select>
                                @error('reservation_timeline')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="resReadiness">État de votre démarche <span class="required-star">*</span></label>
                                <select name="reservation_readiness" id="resReadiness" class="form-select reservation-input">
                                    <option value="ready_to_reserve" @selected(old('reservation_readiness', 'ready_to_reserve') === 'ready_to_reserve')>Prêt à réserver dès maintenant</option>
                                    <option value="needs_reservation_details" @selected(old('reservation_readiness') === 'needs_reservation_details')>Précisions souhaitées avant signature</option>
                                    <option value="needs_financing_confirmation" @selected(old('reservation_readiness') === 'needs_financing_confirmation')>En attente d'accord bancaire</option>
                                    <option value="wants_commercial_appointment" @selected(old('reservation_readiness') === 'wants_commercial_appointment')>Souhaite un échange préalable</option>
                                </select>
                                @error('reservation_readiness')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="desiredDate">Date souhaitée pour la signature de réservation</label>
                                <input
                                    type="date"
                                    name="desired_reservation_date"
                                    id="desiredDate"
                                    class="form-control reservation-input"
                                    value="{{ old('desired_reservation_date') }}"
                                    min="{{ date('Y-m-d') }}"
                                >
                                @error('desired_reservation_date')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="resAppt">Souhaitez-vous un rendez-vous dédié ? <span class="required-star">*</span></label>
                                <select name="reservation_appointment_requested" id="resAppt" class="form-select reservation-input">
                                    <option value="yes" @selected(old('reservation_appointment_requested', 'yes') === 'yes')>Oui, organiser un rendez-vous</option>
                                    <option value="no" @selected(old('reservation_appointment_requested') === 'no')>Non, contact à distance suffisant</option>
                                </select>
                                @error('reservation_appointment_requested')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 acquisition-field">
                                <label class="mb-2">Informations spécifiques souhaitées :</label>
                                @php
                                    $infoRequested = (array) old('reservation_information_requested', []);
                                @endphp
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input reservation-input" type="checkbox" name="reservation_information_requested[]" value="reservation_conditions" id="infoCond" @checked(in_array('reservation_conditions', $infoRequested, true))>
                                            <label class="form-check-label small" for="infoCond">Conditions générales de réservation</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input reservation-input" type="checkbox" name="reservation_information_requested[]" value="reservation_amount" id="infoAmount" @checked(in_array('reservation_amount', $infoRequested, true))>
                                            <label class="form-check-label small" for="infoAmount">Montant du dépôt de garantie</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input reservation-input" type="checkbox" name="reservation_information_requested[]" value="payment_modalities" id="infoModalities" @checked(in_array('payment_modalities', $infoRequested, true))>
                                            <label class="form-check-label small" for="infoModalities">Modalités et échéancier de paiement</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input reservation-input" type="checkbox" name="reservation_information_requested[]" value="required_documents" id="infoDocs" @checked(in_array('required_documents', $infoRequested, true))>
                                            <label class="form-check-label small" for="infoDocs">Pièces justificatives requises</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input reservation-input" type="checkbox" name="reservation_information_requested[]" value="availability_confirmation" id="infoAvail" @checked(in_array('availability_confirmation', $infoRequested, true))>
                                            <label class="form-check-label small" for="infoAvail">Confirmation formelle du blocage du bien</label>
                                        </div>
                                    </div>
                                </div>
                                @error('reservation_information_requested')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 acquisition-field mb-0">
                                <label for="resMessage">Remarques ou souhaits particuliers pour la réservation</label>
                                <textarea
                                    name="reservation_message"
                                    id="resMessage"
                                    rows="3"
                                    maxlength="3000"
                                    class="form-control reservation-input"
                                    placeholder="Indiquez vos éventuelles conditions suspensives, aménagements souhaités ou questions..."
                                >{{ old('reservation_message') }}</textarea>
                                @error('reservation_message')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- 06. CO-ACQUÉREUR --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">6</span>
                            Co-acquéreur
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Ajoutez un conjoint, associé ou co-acheteur participant à l'acquisition.
                        </p>

                        <div class="form-check form-switch mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="has_co_acquirer"
                                value="1"
                                id="hasCoAcquirer"
                                @checked(old('has_co_acquirer'))
                            >
                            <label class="form-check-label fw-medium" for="hasCoAcquirer">
                                Je souhaite ajouter un co-acquéreur à cette demande
                            </label>
                        </div>

                        <div id="coAcquirerFields" class="acquisition-subsection" style="{{ old('has_co_acquirer') ? '' : 'display:none' }}">
                            <div class="row">
                                <div class="col-md-6 acquisition-field">
                                    <label for="coFirstName">Prénom du co-acquéreur <span class="required-star">*</span></label>
                                    <input
                                        type="text"
                                        name="co_acquirer[first_name]"
                                        id="coFirstName"
                                        class="form-control co-input @error('co_acquirer.first_name') is-invalid @enderror"
                                        value="{{ old('co_acquirer.first_name') }}"
                                    >
                                    @error('co_acquirer.first_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="coLastName">Nom du co-acquéreur <span class="required-star">*</span></label>
                                    <input
                                        type="text"
                                        name="co_acquirer[last_name]"
                                        id="coLastName"
                                        class="form-control co-input @error('co_acquirer.last_name') is-invalid @enderror"
                                        value="{{ old('co_acquirer.last_name') }}"
                                    >
                                    @error('co_acquirer.last_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="coPhone">Téléphone du co-acquéreur <span class="required-star">*</span></label>
                                    <input
                                        type="tel"
                                        name="co_acquirer[phone]"
                                        id="coPhone"
                                        class="form-control co-input @error('co_acquirer.phone') is-invalid @enderror"
                                        value="{{ old('co_acquirer.phone') }}"
                                        placeholder="+212 ..."
                                    >
                                    @error('co_acquirer.phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label for="coEmail">E-mail du co-acquéreur</label>
                                    <input
                                        type="email"
                                        name="co_acquirer[email]"
                                        id="coEmail"
                                        class="form-control co-input @error('co_acquirer.email') is-invalid @enderror"
                                        value="{{ old('co_acquirer.email') }}"
                                    >
                                    @error('co_acquirer.email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>


                                <div class="col-12 mt-2">
                                    <hr class="my-2">
                                    <h4 class="h6 text-navy mb-3"><i class="ri-id-card-line me-1 text-gold"></i>CIN du co-acquéreur</h4>
                                </div>

                                <div class="col-md-4 acquisition-field">
                                    <label for="coCinNumber">Numéro CIN / CNI <span class="required-star">*</span></label>
                                    <input
                                        type="text"
                                        name="co_cin_number"
                                        id="coCinNumber"
                                        class="form-control text-uppercase co-input @error('co_cin_number') is-invalid @enderror"
                                        value="{{ old('co_cin_number') }}"
                                        maxlength="30"
                                        placeholder="Ex : AB123456"
                                        disabled
                                        style="text-transform:uppercase"
                                    >
                                    @error('co_cin_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4 acquisition-field">
                                    <label for="coCinRecto">Face avant — Recto <span class="required-star">*</span></label>
                                    <input
                                        type="file"
                                        name="co_cin_recto"
                                        id="coCinRecto"
                                        class="form-control co-input @error('co_cin_recto') is-invalid @enderror"
                                        accept="image/jpeg,image/png,image/jpg,application/pdf"
                                        disabled
                                    >
                                    <small class="text-muted-custom">JPEG, PNG ou PDF – max 5 Mo</small>
                                    @error('co_cin_recto')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4 acquisition-field">
                                    <label for="coCinVerso">Face arrière — Verso <span class="required-star">*</span></label>
                                    <input
                                        type="file"
                                        name="co_cin_verso"
                                        id="coCinVerso"
                                        class="form-control co-input @error('co_cin_verso') is-invalid @enderror"
                                        accept="image/jpeg,image/png,image/jpg,application/pdf"
                                        disabled
                                    >
                                    <small class="text-muted-custom">JPEG, PNG ou PDF – max 5 Mo</small>
                                    @error('co_cin_verso')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12 acquisition-field mb-0">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input co-input @error('co_acquirer_consent') is-invalid @enderror"
                                            type="checkbox"
                                            name="co_acquirer_consent"
                                            value="1"
                                            id="coAcquirerConsent"
                                            @checked(old('co_acquirer_consent'))
                                        >
                                        <label class="form-check-label small" for="coAcquirerConsent">
                                            Je déclare sur l'honneur avoir recueilli l'accord exprès du co-acquéreur pour communiquer ses données personnelles dans le cadre de ce projet immobilier. <span class="required-star">*</span>
                                        </label>
                                        @error('co_acquirer_consent')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 07. PRÉFÉRENCES DE CONTACT --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">7</span>
                            Préférences de contact
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Indiquez comment et quand vous préférez être joint par notre équipe commerciale.
                        </p>

                        <div class="row">
                            <div class="col-md-6 acquisition-field">
                                <label for="contactMethod">Canal de contact privilégié <span class="required-star">*</span></label>
                                <select name="preferred_contact_method" id="contactMethod" class="form-select" required>
                                    <option value="phone" @selected(old('preferred_contact_method') === 'phone')>Téléphone</option>
                                    <option value="whatsapp" @selected(old('preferred_contact_method') === 'whatsapp')>WhatsApp</option>
                                    <option value="email" @selected(old('preferred_contact_method') === 'email')>E-mail</option>
                                </select>
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label for="contactTime">Créneau horaire préféré</label>
                                <select name="preferred_contact_time" id="contactTime" class="form-select">
                                    <option value="anytime" @selected(old('preferred_contact_time', 'anytime') === 'anytime')>N'importe quand dans la journée</option>
                                    <option value="morning" @selected(old('preferred_contact_time') === 'morning')>Matin (09h00 - 12h00)</option>
                                    <option value="afternoon" @selected(old('preferred_contact_time') === 'afternoon')>Après-midi (14h00 - 18h00)</option>
                                    <option value="evening" @selected(old('preferred_contact_time') === 'evening')>Fin de journée (18h00 - 20h00)</option>
                                </select>
                            </div>

                            <div class="col-12 acquisition-field mb-0">
                                <label for="generalMessage">Message complémentaire ou questions</label>
                                <textarea
                                    name="message"
                                    id="generalMessage"
                                    rows="3"
                                    maxlength="3000"
                                    class="form-control"
                                    placeholder="Précisez toute question ou attente particulière..."
                                >{{ old('message') }}</textarea>
                            </div>
                        </div>
                    </section>

                    {{-- 08. CONFIDENTIALITÉ ET CONSENTEMENT --}}
                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            <span class="badge bg-gold text-white rounded-pill px-2 py-1 fs-6 me-1">8</span>
                            Protection des données et confidentialité
                        </h2>
                        <p class="acquisition-card-subtitle">
                            Vos données sont protégées et traitées exclusivement dans le cadre de votre projet immobilier.
                        </p>

                        <div class="p-3 mb-3 bg-light rounded border small text-muted-custom">
                            <p class="mb-2"><strong>Notice légale d'information (Loi marocaine n° 09-08 / CNDP) :</strong></p>
                            <ul class="mb-2 ps-3">
                                <li><strong>Responsable du traitement :</strong> {{ config('app.name', 'CRM Immobilier') }} (Direction Commerciale).</li>
                                <li><strong>Finalités :</strong> Instruction, suivi commercial et administratif de votre demande d'acquisition ou de réservation, et prise de contact personnalisée.</li>
                                <li><strong>Destinataires :</strong> Équipes internes du promoteur (commercial, relation client) et, le cas échéant, nos partenaires bancaires exclusivement si une assistance financière est expressément sollicitée.</li>
                                <li><strong>Caractère obligatoire :</strong> Les champs identifiés par un astérisque (<span class="text-danger">*</span>) sont indispensables à l'instruction de votre dossier. Les autres champs sont facultatifs.</li>
                                <li><strong>Vos droits :</strong> Conformément à la loi n° 09-08 promulguée par le Dahir n° 1-09-15 du 18 février 2009, vous disposez d'un droit d'accès, de rectification et d'opposition au traitement de vos données pour motifs légitimes.</li>
                                <li><strong>Exercice des droits :</strong> Vous pouvez exercer vos droits à tout moment par courrier électronique adressé à la direction commerciale ou via les coordonnées de contact de la plateforme.</li>
                                <li><strong>Récépissé CNDP :</strong> Déclaration en cours d'enregistrement / Référence de récépissé à compléter par le responsable de traitement.</li>
                            </ul>
                        </div>

                        <div class="form-check mb-3">
                            <input
                                class="form-check-input @error('privacy_consent') is-invalid @enderror"
                                type="checkbox"
                                name="privacy_consent"
                                value="1"
                                id="privacyConsent"
                                @checked(old('privacy_consent'))
                                required
                            >
                            <label class="form-check-label small" for="privacyConsent">
                                J'accepte le traitement de mes données personnelles pour l'instruction et le suivi de ma démarche immobilière, conformément à la loi marocaine n° 09-08. <span class="required-star">*</span>
                            </label>
                            @error('privacy_consent')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="marketing_consent"
                                value="1"
                                id="marketingConsent"
                                @checked(old('marketing_consent'))
                            >
                            <label class="form-check-label small" for="marketingConsent">
                                J'accepte de recevoir les nouveautés, offres exclusives et lancements de futurs programmes immobiliers. <span class="text-muted-custom">(Facultatif et indépendant)</span>
                            </label>
                        </div>

                        <p class="acquisition-note mt-3 mb-0">
                            <i class="ri-information-line me-1"></i>
                            L'envoi de cette démarche ne constitue pas un contrat de vente définitif, un appel de fonds ou une obligation de paiement. Elle permet à notre équipe d'étudier votre demande et d'initier l'étude de votre dossier.
                        </p>
                    </section>

                    {{-- 09. BOUTON D'ENVOI --}}
                    <div class="acquisition-card text-center">
                        <button
                            type="submit"
                            class="btn btn-gold acquisition-submit"
                            id="submitAcquisition"
                        >
                            <i class="ri-send-plane-line me-1" id="submitIcon"></i>
                            <span id="submitLabel">
                                {{ $acquisitionType === 'reservation' ? 'Envoyer ma demande de réservation' : 'Envoyer ma demande d\'achat' }}
                            </span>
                        </button>

                        <p class="acquisition-note mt-3 mb-0">
                            Notre équipe commerciale étudiera votre demande dans les plus brefs délais et prendra contact avec vous.
                        </p>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typePurchase = document.getElementById('typePurchase');
    const typeReservation = document.getElementById('typeReservation');
    const purchaseSection = document.getElementById('purchaseSection');
    const reservationSection = document.getElementById('reservationSection');
    const submitLabel = document.getElementById('submitLabel');
    const submitIcon = document.getElementById('submitIcon');

    const purchasePurpose = document.getElementById('purchasePurpose');
    const purchasePurposeOtherContainer = document.getElementById('purchasePurposeOtherContainer');

    const buyerType = document.getElementById('buyerType');
    const companyFields = document.getElementById('companyFields');

    const financingMode = document.getElementById('financingMode');
    const financingFields = document.getElementById('financingFields');
    const chequeFields = document.getElementById('chequeFields');

    const coAcquirerToggle = document.getElementById('hasCoAcquirer');
    const coAcquirerFields = document.getElementById('coAcquirerFields');

    function toggleAcquisitionType() {
        const isPurchase = typePurchase && typePurchase.checked;

        if (isPurchase) {
            purchaseSection.style.display = 'block';
            reservationSection.style.display = 'none';

            // Activer champs achat, désactiver réservation pour éviter soumission de données parasites
            purchaseSection.querySelectorAll('.purchase-input').forEach(el => el.disabled = false);
            reservationSection.querySelectorAll('.reservation-input').forEach(el => el.disabled = true);

            submitLabel.textContent = 'Envoyer ma demande d\'achat';
            if (submitIcon) submitIcon.className = 'ri-home-heart-line me-1';
        } else {
            purchaseSection.style.display = 'none';
            reservationSection.style.display = 'block';

            purchaseSection.querySelectorAll('.purchase-input').forEach(el => el.disabled = true);
            reservationSection.querySelectorAll('.reservation-input').forEach(el => el.disabled = false);

            submitLabel.textContent = 'Envoyer ma demande de réservation';
            if (submitIcon) submitIcon.className = 'ri-bookmark-line me-1';
        }
    }

    function togglePurchasePurposeOther() {
        if (!purchasePurpose || !purchasePurposeOtherContainer) return;
        purchasePurposeOtherContainer.style.display = purchasePurpose.value === 'other' ? 'block' : 'none';
    }

    function toggleCompanyFields() {
        const isCompany = buyerType.value === 'company';
        companyFields.style.display = isCompany ? 'block' : 'none';
        companyFields.querySelectorAll('input').forEach(el => el.disabled = !isCompany);
    }

    function toggleFinancingFields() {
        const mode = financingMode.value;
        const showCredit = ['bank_credit', 'mixed'].includes(mode);
        const showCheque = mode === 'cheque';

        financingFields.style.display = showCredit ? 'block' : 'none';
        financingFields.querySelectorAll('input, select').forEach(el => el.disabled = !showCredit);

        if (chequeFields) {
            chequeFields.style.display = showCheque ? 'block' : 'none';
            chequeFields.querySelectorAll('.cheque-input').forEach(el => {
                el.disabled = !showCheque;
                if (el.id === 'chequeImage') el.required = showCheque;
            });
        }
    }

    function toggleCoAcquirerFields() {
        const show = coAcquirerToggle.checked;
        coAcquirerFields.style.display = show ? 'block' : 'none';
        coAcquirerFields.querySelectorAll('.co-input').forEach(el => el.disabled = !show);
    }

    if (typePurchase) typePurchase.addEventListener('change', toggleAcquisitionType);
    if (typeReservation) typeReservation.addEventListener('change', toggleAcquisitionType);
    if (purchasePurpose) purchasePurpose.addEventListener('change', togglePurchasePurposeOther);
    if (buyerType) buyerType.addEventListener('change', toggleCompanyFields);
    if (financingMode) financingMode.addEventListener('change', toggleFinancingFields);
    if (coAcquirerToggle) coAcquirerToggle.addEventListener('change', toggleCoAcquirerFields);

    // Initialisation au chargement de la page
    toggleAcquisitionType();
    togglePurchasePurposeOther();
    toggleCompanyFields();
    toggleFinancingFields();
    toggleCoAcquirerFields();

    // Loader lors de la soumission
    document.getElementById('acquisitionForm').addEventListener('submit', function () {
        const button = document.getElementById('submitAcquisition');
        button.disabled = true;
        button.innerHTML = '<i class="ri-loader-4-line ri-spin me-1"></i> Traitement de votre demande en cours...';
    });
});
</script>

@endsection
