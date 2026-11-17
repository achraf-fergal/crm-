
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
    $city = old('city', $client?->city ?? '');

    $address = old('address', $client?->address ?? '');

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

    $financingMode = old('financing_mode', 'undecided');
    $buyerType = old('buyer_type', 'individual');
@endphp

<style>
.acquisition-page {
    padding: 3rem 0 5rem;
}

.acquisition-page .page-heading {
    margin-bottom: 2rem;
}

.acquisition-page .section-label {
    color: var(--gold);
    font-family: var(--font-display);
    font-style: italic;
}

.acquisition-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.8rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--shadow-sm);
}

.acquisition-card-title {
    font-family: var(--font-display);
    font-size: 1.35rem;
    color: var(--navy);
    margin-bottom: 1.3rem;
}

.acquisition-field {
    margin-bottom: 1.2rem;
}

.acquisition-field label {
    font-weight: 600;
    font-size: .86rem;
    margin-bottom: .45rem;
    color: var(--navy);
}

.acquisition-field .form-control,
.acquisition-field .form-select {
    min-height: 47px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: .7rem .9rem;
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
    top: 105px;
}

.property-summary-image {
    height: 235px;
    overflow: hidden;
    border-radius: var(--radius-lg);
    background: var(--ivory);
    margin-bottom: 1.3rem;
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
    padding: .7rem 0;
    border-bottom: 1px solid var(--border);
    font-size: .88rem;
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
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.2rem;
    transition: var(--transition);
}

.acquisition-choice input:checked + .choice-content {
    border: 2px solid var(--gold);
    background: #FCFAF5;
}

.choice-content i {
    color: var(--gold);
    font-size: 1.8rem;
    margin-bottom: .7rem;
}

.choice-content strong {
    display: block;
    color: var(--navy);
    font-size: 1rem;
}

.choice-content small {
    color: var(--text-muted);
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
    min-height: 53px;
    font-size: .95rem;
}

.acquisition-note {
    color: var(--text-muted);
    font-size: .82rem;
    line-height: 1.6;
}

@media(max-width:991px) {
    .property-summary {
        position: static;
    }
}

@media(max-width:575px) {
    .acquisition-page {
        padding: 2rem 0 3rem;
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
            <a href="{{ route('public.properties.show', ['reference' => $property->reference]) }}" class="btn btn-sm btn-outline-secondary mb-3">
                <i class="ri-arrow-left-line me-1"></i>Retour à la fiche du bien
            </a>
            <div class="section-label">Votre projet immobilier</div>

            <h1 class="section-title">
                Demande d'achat ou de réservation
            </h1>

            <p class="section-lead">
                Complétez les informations suivantes afin que
                notre équipe puisse étudier votre demande et
                vous accompagner dans votre projet.
            </p>
        </div>

        <div class="row g-4">

            {{-- PROPERTY SUMMARY --}}

            <div class="col-lg-4">
                <div class="acquisition-card property-summary">

                    <div class="acquisition-card-title">
                        Votre appartement
                    </div>

                    <div class="property-summary-image">
                        @if($coverUrl)
                            <img
                                src="{{ $coverUrl }}"
                                alt="{{ $property->title }}"
                            >
                        @else
                            <div class="property-placeholder">
                                <i class="ri-building-2-line"></i>
                            </div>
                        @endif
                    </div>

                    <span class="property-reference">
                        {{ $property->reference }}
                    </span>

                    <h3 class="mt-3 mb-2">
                        {{ $property->title }}
                    </h3>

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
                            <span>Surface</span>
                            <strong>{{ $property->surface }} m²</strong>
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

                    <div class="mt-4 pt-3 border-top">
                        <small class="text-muted-custom d-block mb-1">
                            Prix affiché
                        </small>

                        <div class="detail-price">
                            @if($property->price !== null)
                                {{ number_format((float) $property->price, 0, ',', ' ') }}
                                DH
                            @else
                                Prix sur demande
                            @endif
                        </div>
                    </div>

                    <div class="alert alert-light small mt-3 mb-0">
                        <i class="ri-lock-line me-1"></i>
                        Les informations de ce bien proviennent
                        du CRM et de la Maquette.
                    </div>

                </div>
            </div>

            {{-- ACQUISITION FORM --}}

            <div class="col-lg-8">

                <form
                    method="POST"
                    action="{{ route('public.acquisition-requests.store-by-reference', ['reference' => $property->reference]) }}"
                    id="acquisitionForm"
                >
                    @csrf

                    {{-- TYPE OF REQUEST --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            01. Votre demande
                        </h2>

                        <p class="text-muted-custom small">
                            Choisissez le type de démarche souhaitée.
                        </p>

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="acquisition-choice position-relative">
                                    <input
                                        type="radio"
                                        name="acquisition_type"
                                        value="purchase"
                                        {{ old('acquisition_type', 'purchase') === 'purchase' ? 'checked' : '' }}
                                        required
                                    >

                                    <span class="choice-content">
                                        <i class="ri-home-heart-line"></i>
                                        <strong>Acheter ce bien</strong>
                                        <small>
                                            Je souhaite acquérir cet appartement.
                                        </small>
                                    </span>
                                </label>
                            </div>

                            <div class="col-md-6">
                                <label class="acquisition-choice position-relative">
                                    <input
                                        type="radio"
                                        name="acquisition_type"
                                        value="reservation"
                                        {{ old('acquisition_type') === 'reservation' ? 'checked' : '' }}
                                        required
                                    >

                                    <span class="choice-content">
                                        <i class="ri-bookmark-line"></i>
                                        <strong>Réserver ce bien</strong>
                                        <small>
                                            Je souhaite entamer une démarche
                                            de réservation.
                                        </small>
                                    </span>
                                </label>
                            </div>

                        </div>

                        @error('acquisition_type')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </section>

                    {{-- PERSONAL INFORMATION --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            02. Vos informations personnelles
                        </h2>

                        <div class="row">

                            <div class="col-md-6 acquisition-field">
                                <label>
                                    Prénom <span class="required-star">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="first_name"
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
                                <label>
                                    Nom <span class="required-star">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="last_name"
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
                                <label>
                                    Téléphone <span class="required-star">*</span>
                                </label>

                                <input
                                    type="tel"
                                    name="phone"
                                    class="form-control @error('phone') is-invalid @enderror"
                                    value="{{ $phone }}"
                                    maxlength="30"
                                    autocomplete="tel"
                                    required
                                >

                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label>Adresse e-mail du compte</label>

                                <input
                                    type="email"
                                    class="form-control"
                                    value="{{ $user->email }}"
                                    readonly
                                >

                                <small class="text-muted-custom">
                                    Cette adresse provient de votre compte CRM.
                                </small>
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label>Pays de résidence</label>

                                <input
                                    type="text"
                                    name="country_of_residence"
                                    class="form-control"
                                    value="{{ old('country_of_residence') }}"
                                    maxlength="100"
                                >
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label>Ville</label>

                                <input
                                    type="text"
                                    name="city"
                                    class="form-control"
                                    value="{{ $city }}"
                                    maxlength="100"
                                >
                            </div>

                            <div class="col-12 acquisition-field mb-0">
                                <label>Adresse complète</label>

                                <input
                                    type="text"
                                    name="address"
                                    class="form-control"
                                    value="{{ $address }}"
                                    maxlength="500"
                                >
                            </div>

                        </div>
                    </section>

                    {{-- BUYER PROFILE --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            03. Profil de l'acquéreur
                        </h2>

                        <div class="acquisition-field">
                            <label>
                                Vous achetez en tant que
                                <span class="required-star">*</span>
                            </label>

                            <select
                                name="buyer_type"
                                id="buyerType"
                                class="form-select"
                                required
                            >
                                <option
                                    value="individual"
                                    {{ $buyerType === 'individual' ? 'selected' : '' }}
                                >
                                    Particulier
                                </option>

                                <option
                                    value="company"
                                    {{ $buyerType === 'company' ? 'selected' : '' }}
                                >
                                    Société
                                </option>
                            </select>
                        </div>

                        <div
                            id="companyFields"
                            class="acquisition-subsection"
                            style="{{ $buyerType === 'company' ? '' : 'display:none' }}"
                        >
                            <h3 class="h6 mb-3">Informations de la société</h3>

                            <div class="row">

                                <div class="col-md-6 acquisition-field">
                                    <label>
                                        Raison sociale
                                        <span class="required-star">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="company_name"
                                        class="form-control"
                                        value="{{ old('company_name') }}"
                                        maxlength="190"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label>
                                        Nom du représentant
                                        <span class="required-star">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        name="representative_name"
                                        class="form-control"
                                        value="{{ old('representative_name') }}"
                                        maxlength="190"
                                    >
                                </div>

                                <div class="col-12 acquisition-field mb-0">
                                    <label>Fonction du représentant</label>

                                    <input
                                        type="text"
                                        name="representative_function"
                                        class="form-control"
                                        value="{{ old('representative_function') }}"
                                        maxlength="100"
                                    >
                                </div>

                            </div>
                        </div>
                    </section>

                    {{-- FINANCING --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            04. Financement de votre acquisition
                        </h2>

                        <div class="acquisition-field">
                            <label>
                                Mode de financement
                                <span class="required-star">*</span>
                            </label>

                            <select
                                name="financing_mode"
                                id="financingMode"
                                class="form-select"
                                required
                            >
                                <option value="undecided"
                                    {{ $financingMode === 'undecided' ? 'selected' : '' }}>
                                    Pas encore décidé
                                </option>

                                <option value="cash"
                                    {{ $financingMode === 'cash' ? 'selected' : '' }}>
                                    Comptant
                                </option>

                                <option value="bank_credit"
                                    {{ $financingMode === 'bank_credit' ? 'selected' : '' }}>
                                    Crédit bancaire
                                </option>

                                <option value="mixed"
                                    {{ $financingMode === 'mixed' ? 'selected' : '' }}>
                                    Financement mixte
                                </option>
                            </select>
                        </div>

                        <div
                            id="financingFields"
                            class="acquisition-subsection"
                            style="{{ in_array($financingMode, ['bank_credit', 'mixed']) ? '' : 'display:none' }}"
                        >
                            <div class="row">

                                <div class="col-12 acquisition-field">
                                    <label>Banque envisagée</label>

                                    <input
                                        type="text"
                                        name="bank_name"
                                        class="form-control"
                                        value="{{ old('bank_name') }}"
                                        maxlength="190"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label>
                                        Apport personnel estimé (DH)
                                    </label>

                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="personal_contribution"
                                        class="form-control"
                                        value="{{ old('personal_contribution') }}"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label>
                                        Montant du crédit estimé (DH)
                                    </label>

                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="estimated_credit"
                                        class="form-control"
                                        value="{{ old('estimated_credit') }}"
                                    >
                                </div>

                                <div class="col-12 acquisition-field mb-0">
                                    <label>État du financement</label>

                                    <select name="financing_status" class="form-select">
                                        <option value="">Sélectionner</option>
                                        <option value="not_started"
                                            @selected(old('financing_status') === 'not_started')>
                                            Non commencé
                                        </option>
                                        <option value="in_progress"
                                            @selected(old('financing_status') === 'in_progress')>
                                            En cours
                                        </option>
                                        <option value="pre_approved"
                                            @selected(old('financing_status') === 'pre_approved')>
                                            Pré-accord obtenu
                                        </option>
                                    </select>
                                </div>

                            </div>
                        </div>

                        <div class="acquisition-field mt-3 mb-0">
                            <label>Budget estimé pour cette acquisition (DH)</label>

                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="estimated_budget"
                                class="form-control"
                                value="{{ $budget }}"
                            >
                        </div>
                    </section>

                    {{-- ACQUISITION TIMELINE --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            05. Calendrier de votre projet
                        </h2>

                        <div class="acquisition-field mb-0">
                            <label>
                                Quand souhaitez-vous concrétiser votre projet ?
                                <span class="required-star">*</span>
                            </label>

                            <select
                                name="acquisition_timeline"
                                class="form-select"
                                required
                            >
                                <option value="">Sélectionner</option>

                                <option value="asap"
                                    @selected(old('acquisition_timeline', 'asap') === 'asap')>
                                    Dès que possible
                                </option>

                                <option value="1_3_months"
                                    @selected(old('acquisition_timeline') === '1_3_months')>
                                    Dans 1 à 3 mois
                                </option>

                                <option value="3_6_months"
                                    @selected(old('acquisition_timeline') === '3_6_months')>
                                    Dans 3 à 6 mois
                                </option>

                                <option value="later"
                                    @selected(old('acquisition_timeline') === 'later')>
                                    Plus tard
                                </option>
                            </select>
                        </div>
                    </section>

                    {{-- CO-ACQUIRER --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            06. Co-acquéreur
                        </h2>

                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="has_co_acquirer"
                                value="1"
                                id="hasCoAcquirer"
                                @checked(old('has_co_acquirer'))
                            >

                            <label class="form-check-label" for="hasCoAcquirer">
                                Je souhaite ajouter un co-acquéreur.
                            </label>
                        </div>

                        <div
                            id="coAcquirerFields"
                            class="acquisition-subsection"
                            style="{{ old('has_co_acquirer') ? '' : 'display:none' }}"
                        >
                            <div class="row">

                                <div class="col-md-6 acquisition-field">
                                    <label>Prénom</label>

                                    <input
                                        type="text"
                                        name="co_acquirer[first_name]"
                                        class="form-control"
                                        value="{{ old('co_acquirer.first_name') }}"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label>Nom</label>

                                    <input
                                        type="text"
                                        name="co_acquirer[last_name]"
                                        class="form-control"
                                        value="{{ old('co_acquirer.last_name') }}"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field">
                                    <label>Téléphone</label>

                                    <input
                                        type="tel"
                                        name="co_acquirer[phone]"
                                        class="form-control"
                                        value="{{ old('co_acquirer.phone') }}"
                                    >
                                </div>

                                <div class="col-md-6 acquisition-field mb-0">
                                    <label>E-mail</label>

                                    <input
                                        type="email"
                                        name="co_acquirer[email]"
                                        class="form-control"
                                        value="{{ old('co_acquirer.email') }}"
                                    >
                                </div>

                            </div>
                        </div>
                    </section>

                    {{-- CONTACT PREFERENCES --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            07. Préférences de contact
                        </h2>

                        <div class="row">

                            <div class="col-md-6 acquisition-field">
                                <label>
                                    Moyen de contact préféré
                                    <span class="required-star">*</span>
                                </label>

                                <select
                                    name="preferred_contact_method"
                                    class="form-select"
                                    required
                                >
                                    <option value="phone"
                                        @selected(old('preferred_contact_method') === 'phone')>
                                        Téléphone
                                    </option>

                                    <option value="email"
                                        @selected(old('preferred_contact_method') === 'email')>
                                        E-mail
                                    </option>

                                    <option value="whatsapp"
                                        @selected(old('preferred_contact_method') === 'whatsapp')>
                                        WhatsApp
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-6 acquisition-field">
                                <label>Moment préféré</label>

                                <select
                                    name="preferred_contact_time"
                                    class="form-select"
                                >
                                    <option value="anytime"
                                        @selected(old('preferred_contact_time', 'anytime') === 'anytime')>
                                        N'importe quand
                                    </option>

                                    <option value="morning"
                                        @selected(old('preferred_contact_time') === 'morning')>
                                        Matin
                                    </option>

                                    <option value="afternoon"
                                        @selected(old('preferred_contact_time') === 'afternoon')>
                                        Après-midi
                                    </option>

                                    <option value="evening"
                                        @selected(old('preferred_contact_time') === 'evening')>
                                        Soir
                                    </option>
                                </select>
                            </div>

                            <div class="col-12 acquisition-field mb-0">
                                <label>Message complémentaire</label>

                                <textarea
                                    name="message"
                                    rows="4"
                                    maxlength="3000"
                                    class="form-control"
                                    placeholder="Précisez vos questions ou vos attentes concernant ce bien..."
                                >{{ old('message') }}</textarea>
                            </div>

                        </div>
                    </section>

                    {{-- PRIVACY --}}

                    <section class="acquisition-card">
                        <h2 class="acquisition-card-title">
                            08. Confidentialité et consentement
                        </h2>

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
                                J'accepte le traitement de mes données
                                personnelles pour l'étude et le suivi
                                de ma demande.
                                <span class="required-star">*</span>
                            </label>

                            @error('privacy_consent')
                                <div class="text-danger small">{{ $message }}</div>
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
                                J'accepte de recevoir des actualités et
                                offres commerciales.
                                <span class="text-muted-custom">(Facultatif)</span>
                            </label>
                        </div>

                        <p class="acquisition-note mt-3 mb-0">
                            L'envoi de cette demande ne constitue pas
                            un contrat de vente, une réservation juridique
                            ou une confirmation de paiement.
                        </p>
                    </section>

                    {{-- SUBMIT --}}

                    <div class="acquisition-card">
                        <button
                            type="submit"
                            class="btn btn-gold acquisition-submit"
                            id="submitAcquisition"
                        >
                            <i class="ri-send-plane-line"></i>
                            Envoyer ma demande
                        </button>

                        <p class="text-center acquisition-note mt-3 mb-0">
                            Notre équipe commerciale étudiera votre demande
                            et prendra contact avec vous.
                        </p>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const buyerType = document.getElementById('buyerType');
    const companyFields = document.getElementById('companyFields');

    const financingMode = document.getElementById('financingMode');
    const financingFields = document.getElementById('financingFields');

    const coAcquirerToggle = document.getElementById('hasCoAcquirer');
    const coAcquirerFields = document.getElementById('coAcquirerFields');

    function toggleCompanyFields() {
        companyFields.style.display =
            buyerType.value === 'company' ? 'block' : 'none';
    }

    function toggleFinancingFields() {
        financingFields.style.display =
            ['bank_credit', 'mixed'].includes(financingMode.value)
                ? 'block'
                : 'none';
    }

    function toggleCoAcquirerFields() {
        coAcquirerFields.style.display =
            coAcquirerToggle.checked ? 'block' : 'none';
    }

    buyerType.addEventListener('change', toggleCompanyFields);
    financingMode.addEventListener('change', toggleFinancingFields);
    coAcquirerToggle.addEventListener('change', toggleCoAcquirerFields);

    toggleCompanyFields();
    toggleFinancingFields();
    toggleCoAcquirerFields();

    document.getElementById('acquisitionForm')
        .addEventListener('submit', function () {
            const button = document.getElementById('submitAcquisition');

            button.disabled = true;
            button.innerHTML =
                '<i class="ri-loader-4-line"></i> Envoi en cours...';
        });
});
</script>

@endsection
