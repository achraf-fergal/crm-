@csrf

<div class="row">

    {{-- Référence --}}
    @if(isset($transaction) && $transaction->exists)
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Référence
        </label>

        <input
            type="text"
            class="form-control"
            value="{{ $transaction->reference }}"
            readonly>

    </div>
    @endif

    {{-- Client --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Client <span class="text-danger">*</span>
        </label>

        <select
            name="client_id"
            id="client_id"
            class="form-select @error('client_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($clients as $client)

                <option
                    value="{{ $client->id }}"
                    {{ old('client_id', $transaction->client_id ?? '') == $client->id ? 'selected' : '' }}>

                    {{ $client->full_name }}
                    @if($client->status == 'prospect') (Prospect) @else (Client) @endif

                </option>

            @endforeach

        </select>

        @error('client_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Bien --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Bien immobilier <span class="text-danger">*</span>
        </label>

        <select
            name="property_id"
            id="property_id"
            class="form-select @error('property_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($properties as $property)

                <option
                    value="{{ $property->id }}"
                    data-status="{{ $property->propertyStatus?->code }}"
                    {{ old('property_id', $transaction->property_id ?? '') == $property->id ? 'selected' : '' }}>

                    {{ $property->reference }}
                    @if($property->propertyStatus?->code === 'reserved') — Réservé @endif
                    @if($property->propertyStatus?->code === 'sold') — Vendu @endif

                </option>

            @endforeach

        </select>

        @error('property_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Agent --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Agent commercial <span class="text-danger">*</span>
        </label>

        <select
            name="user_id"
            class="form-select @error('user_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($users as $user)

                <option
                    value="{{ $user->id }}"
                    {{ old('user_id', $transaction->user_id ?? '') == $user->id ? 'selected' : '' }}>

                    {{ $user->name }}

                </option>

            @endforeach

        </select>

        @error('user_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Rendez-vous d'origine --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Rendez-vous d'origine
        </label>

        <select
            name="appointment_id"
            id="appointment_id"
            class="form-select @error('appointment_id') is-invalid @enderror">

            <option value="">-- Aucun --</option>

            @foreach($appointments as $appointment)

                <option
                    value="{{ $appointment->id }}"
                    data-client-id="{{ $appointment->client_id }}"
                    data-property-id="{{ $appointment->property_id }}"
                    {{ old('appointment_id', $transaction->appointment_id ?? '') == $appointment->id ? 'selected' : '' }}>

                    {{ $appointment->reference }}
                    — {{ $appointment->client->full_name ?? '-' }}
                    — {{ $appointment->property->reference ?? '-' }}

                </option>

            @endforeach

        </select>

        @error('appointment_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Prix de vente --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Prix de vente <span class="text-danger">*</span>
        </label>

        <input
            type="number"
            step="0.01"
            name="sale_price"
            class="form-control @error('sale_price') is-invalid @enderror"
            value="{{ old('sale_price', $transaction->sale_price ?? '') }}">

        @error('sale_price')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Montant réservation --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Montant de réservation
        </label>

        <input
            type="number"
            step="0.01"
            name="reservation_amount"
            class="form-control @error('reservation_amount') is-invalid @enderror"
            value="{{ old('reservation_amount', $transaction->reservation_amount ?? '') }}">

        @error('reservation_amount')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Statut --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Statut <span class="text-danger">*</span>
        </label>

        <select
            name="status"
            class="form-select @error('status') is-invalid @enderror">

            @foreach([
                'prospect' => 'Prospect',
                'negociation' => 'Négociation',
                'reservation' => 'Réservation',
                'contrat_signe' => 'Contrat signé',
                'paiement' => 'Paiement',
                'vendu' => 'Vendu',
                'annule' => 'Annulé',
            ] as $value => $label)

                <option
                    value="{{ $value }}"
                    {{ old('status', $transaction->status ?? 'prospect') == $value ? 'selected' : '' }}>

                    {{ $label }}

                </option>

            @endforeach

        </select>

        @error('status')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Mode de paiement --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Mode de paiement
        </label>

        <select
            name="payment_method_id"
            class="form-select @error('payment_method_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($paymentMethods as $method)

                <option
                    value="{{ $method->id }}"
                    {{ old('payment_method_id', $transaction->payment_method_id ?? '') == $method->id ? 'selected' : '' }}>

                    {{ $method->name }}

                </option>

            @endforeach

        </select>

        @error('payment_method_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Date contrat signé --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date de signature du contrat
        </label>

        <input
            type="date"
            name="contract_signed_at"
            class="form-control @error('contract_signed_at') is-invalid @enderror"
            value="{{ old('contract_signed_at', isset($transaction) && $transaction->contract_signed_at ? $transaction->contract_signed_at->format('Y-m-d') : '') }}">

        @error('contract_signed_at')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Date paiement complété --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date de paiement complet
        </label>

        <input
            type="date"
            name="payment_completed_at"
            class="form-control @error('payment_completed_at') is-invalid @enderror"
            value="{{ old('payment_completed_at', isset($transaction) && $transaction->payment_completed_at ? $transaction->payment_completed_at->format('Y-m-d') : '') }}">

        @error('payment_completed_at')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Notes --}}
    <div class="col-md-12 mb-4">

        <label class="form-label fw-semibold">
            Notes
        </label>

        <textarea
            name="notes"
            rows="4"
            class="form-control">{{ old('notes', $transaction->notes ?? '') }}</textarea>

    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        {{ isset($transaction) ? 'Mettre à jour' : 'Enregistrer' }}

    </button>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const appointmentSelect = document.getElementById('appointment_id');
    const clientSelect = document.getElementById('client_id');
    const propertySelect = document.getElementById('property_id');

    appointmentSelect.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        const clientId = selected.dataset.clientId;
        const propertyId = selected.dataset.propertyId;

        if (clientId) {
            clientSelect.value = clientId;
        }

        if (propertyId) {
            propertySelect.value = propertyId;
        }
    });

});
</script>
<!-- @php
    $isEditing = isset($transaction) && $transaction->exists;

    $currentStatus = old(
        'status',
        $transaction->status ?? 'negociation'
    );

    $reservationStatuses = [
        'reservation',
        'contrat_signe',
        'paiement',
        'vendu',
    ];

    $isReservation = in_array(
        $currentStatus,
        $reservationStatuses,
        true
    );

    $selectedClient = old(
        'client_id',
        $transaction->client_id ?? ''
    );

    $selectedProperty = old(
        'property_id',
        $transaction->property_id ?? ''
    );
@endphp

<div class="transaction-form-fields">

    {{-- CSRF est géré par la vue parent --}}

    {{-- 01 : Type d'opération --}}
    @if(!$isEditing)

        <section class="transaction-section">

            <div class="section-heading">
                <span class="section-number">01</span>

                <div>
                    <h5>Type d'opération</h5>
                    <p>Choisissez l'opération à enregistrer</p>
                </div>
            </div>

            <div class="operation-options">

                <button
                    type="button"
                    class="operation-card {{ $currentStatus === 'negociation' ? 'active' : '' }}"
                    data-operation="negociation">

                    <i class="bi bi-house-check"></i>

                    <strong>Ouvrir un dossier d'achat</strong>

                    <span>
                        Enregistrer une acquisition en cours
                    </span>

                </button>

                <button
                    type="button"
                    class="operation-card {{ $currentStatus === 'reservation' ? 'active' : '' }}"
                    data-operation="reservation">

                    <i class="bi bi-calendar-check"></i>

                    <strong>Réserver ce bien</strong>

                    <span>
                        Enregistrer une réservation
                    </span>

                </button>

            </div>

            <input
                type="hidden"
                name="status"
                id="transaction_status"
                value="{{ $currentStatus }}">

        </section>

    @else

        {{-- Statut modifiable dans le formulaire d'édition --}}
        <section class="transaction-section">

            <div class="section-heading">
                <span class="section-number">01</span>
                <div>
                    <h5>Statut de la transaction</h5>
                    <p>Suivi de l'opération existante</p>
                </div>
            </div>

            <select
                name="status"
                id="transaction_status"
                class="form-select @error('status') is-invalid @enderror">

                @foreach([
                    'prospect' => 'Prospect',
                    'negociation' => 'Négociation',
                    'reservation' => 'Réservation',
                    'contrat_signe' => 'Contrat signé',
                    'paiement' => 'Paiement',
                    'vendu' => 'Vendu',
                    'annule' => 'Annulé',
                ] as $value => $label)

                    <option
                        value="{{ $value }}"
                        {{ $currentStatus === $value ? 'selected' : '' }}>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

        </section>

    @endif


    {{-- 02 : Acheteur --}}
    <section class="transaction-section">

        <div class="section-heading">

            <span class="section-number">02</span>

            <div>
                <h5>Informations de l'acheteur</h5>
                <p>Sélectionnez un client déjà enregistré dans le CRM</p>
            </div>

        </div>

        <div class="row g-3">

            <div class="col-lg-8">

                <label class="form-label">
                    Client <span class="text-danger">*</span>
                </label>

                <select
                    name="client_id"
                    id="client_id"
                    required
                    class="form-select @error('client_id') is-invalid @enderror">

                    <option value="">Rechercher un client...</option>

                    @foreach($clients as $client)

                        <option
                            value="{{ $client->id }}"
                            data-name="{{ $client->full_name }}"
                            data-phone="{{ $client->phone }}"
                            data-email="{{ $client->email }}"
                            data-city="{{ $client->city }}"
                            data-address="{{ $client->address }}"
                            {{ (string)$selectedClient === (string)$client->id ? 'selected' : '' }}>

                            {{ $client->full_name }}
                            — {{ $client->reference }}

                        </option>

                    @endforeach

                </select>

                @error('client_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="col-lg-4 d-flex align-items-end">

                <a
                    href="{{ route('clients.create') }}"
                    target="_blank"
                    class="btn btn-outline-success w-100">

                    <i class="bi bi-person-plus"></i>
                    Nouveau client

                </a>

            </div>

        </div>

        <div
            id="buyer-preview"
            class="selection-preview mt-3 d-none">

            <div class="preview-icon">
                <i class="bi bi-person"></i>
            </div>

            <div class="preview-content">

                <strong id="buyer-name">—</strong>

                <div class="preview-details">

                    <span id="buyer-phone">—</span>
                    <span id="buyer-email">—</span>
                    <span id="buyer-city">—</span>

                </div>

                <div id="buyer-address" class="small text-muted"></div>

            </div>

            <span class="preview-tag">
                Client CRM
            </span>

        </div>

    </section>


    {{-- 03 : Bien immobilier --}}
    <section class="transaction-section">

        <div class="section-heading">

            <span class="section-number">03</span>

            <div>
                <h5>Bien immobilier</h5>
                <p>Sélectionnez l'unité concernée par l'opération</p>
            </div>

        </div>

        <div class="form-group">

            <label class="form-label">
                Bien <span class="text-danger">*</span>
            </label>

            <select
                name="property_id"
                id="property_id"
                required
                class="form-select @error('property_id') is-invalid @enderror">

                <option value="">Sélectionner un bien immobilier...</option>

                @foreach($properties as $property)

                    @php
                        $statusCode = $property->propertyStatus?->code;

                        $isCurrentProperty = $isEditing
                            && $transaction->property_id == $property->id;

                        $disabledSold = $statusCode === 'sold'
                            && !$isCurrentProperty;
                    @endphp

                    <option
                        value="{{ $property->id }}"

                        data-reference="{{ $property->reference }}"
                        data-title="{{ $property->title }}"
                        data-price="{{ $property->price }}"
                        data-surface="{{ $property->surface }}"
                        data-type="{{ $property->propertyType?->name }}"
                        data-phase="{{ $property->phase?->name }}"
                        data-project="{{ $property->phase?->project?->label }}"
                        data-status="{{ $statusCode }}"

                        {{ (string)$selectedProperty === (string)$property->id ? 'selected' : '' }}

                        {{ $disabledSold ? 'disabled' : '' }}>

                        {{ $property->reference }}
                        — {{ $property->title }}

                        @if($statusCode === 'reserved')
                            — Réservé
                        @elseif($statusCode === 'sold')
                            — Vendu
                        @endif

                    </option>

                @endforeach

            </select>

            @error('property_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

        </div>

        <div
            id="property-preview"
            class="property-preview mt-3 d-none">

            <div class="d-flex justify-content-between align-items-start">

                <div>
                    <span class="preview-label">
                        BIEN SÉLECTIONNÉ
                    </span>

                    <h5 id="property-title" class="mt-2 mb-1">—</h5>

                    <span id="property-reference" class="text-muted small">—</span>
                </div>

                <span id="property-status" class="badge bg-success">
                    —
                </span>

            </div>

            <div class="property-preview-grid mt-3">

                <div>
                    <span>Projet</span>
                    <strong id="property-project">—</strong>
                </div>

                <div>
                    <span>Tranche</span>
                    <strong id="property-phase">—</strong>
                </div>

                <div>
                    <span>Type de bien</span>
                    <strong id="property-type">—</strong>
                </div>

                <div>
                    <span>Surface</span>
                    <strong id="property-surface">—</strong>
                </div>

                <div>
                    <span>Prix initial</span>
                    <strong id="property-initial-price">—</strong>
                </div>

            </div>

        </div>

    </section>


    {{-- 04 : Conditions commerciales --}}
    <section class="transaction-section">

        <div class="section-heading">

            <span class="section-number">04</span>

            <div>
                <h5>Conditions commerciales</h5>
                <p>Définissez le prix négocié avec l'acheteur</p>
            </div>

        </div>

        <div class="row g-3">

            <div class="col-md-6">

                <label class="form-label">
                    Prix initial du bien
                </label>

                <input
                    type="text"
                    id="initial-price-input"
                    class="form-control"
                    readonly
                    placeholder="Sélectionnez un bien">

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Prix de vente convenu
                    <span class="text-danger">*</span>
                </label>

                <input
                    type="number"
                    step="0.01"
                    min="0"
                    name="sale_price"
                    id="sale_price"
                    required
                    class="form-control @error('sale_price') is-invalid @enderror"
                    value="{{ old('sale_price', $transaction->sale_price ?? '') }}"
                    placeholder="Prix convenu avec le client">

                @error('sale_price')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Réduction calculée
                </label>

                <input
                    type="text"
                    id="discount-preview"
                    class="form-control"
                    readonly
                    value="—">

                <small class="text-muted">
                    Différence entre prix initial et prix négocié.
                </small>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Mode de règlement envisagé
                </label>

                <select
                    name="payment_method_id"
                    class="form-select @error('payment_method_id') is-invalid @enderror">

                    <option value="">À déterminer</option>

                    @foreach($paymentMethods as $method)

                        <option
                            value="{{ $method->id }}"
                            {{ old('payment_method_id', $transaction->payment_method_id ?? '') == $method->id ? 'selected' : '' }}>

                            {{ $method->name }}

                        </option>

                    @endforeach

                </select>

                @error('payment_method_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Ce choix n'est pas une confirmation d'encaissement.
                </small>

            </div>

        </div>

    </section>


    {{-- 05 : Réservation --}}
    <section
        id="reservation-section"
        class="transaction-section {{ $isReservation ? '' : 'd-none' }}">

        <div class="section-heading">

            <span class="section-number">05</span>

            <div>
                <h5>Informations de réservation</h5>
                <p>Données relatives à la réservation du bien</p>
            </div>

        </div>

        <div class="row g-3">

            <div class="col-md-6">

                <label class="form-label">
                    Montant de réservation convenu
                </label>

                <input
                    type="number"
                    min="0"
                    step="0.01"
                    name="reservation_amount"
                    id="reservation_amount"
                    class="form-control @error('reservation_amount') is-invalid @enderror"
                    value="{{ old('reservation_amount', $transaction->reservation_amount ?? '') }}">

                @error('reservation_amount')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <small class="text-muted">
                    Montant convenu, et non montant effectivement encaissé.
                </small>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Date de signature du contrat
                </label>

                <input
                    type="date"
                    name="contract_signed_at"
                    class="form-control @error('contract_signed_at') is-invalid @enderror"
                    value="{{ old(
                        'contract_signed_at',
                        isset($transaction) && $transaction->contract_signed_at
                            ? $transaction->contract_signed_at->format('Y-m-d')
                            : ''
                    ) }}">

                @error('contract_signed_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="col-12">

                <div class="alert alert-info mb-0">

                    <i class="bi bi-info-circle"></i>

                    Les dates légales de rétractation et de validité
                    devront être calculées selon le type juridique
                    de vente et la date réelle du contrat.

                </div>

            </div>

        </div>

    </section>


    {{-- 06 : Suivi commercial --}}
    <section class="transaction-section">

        <div class="section-heading">

            <span class="section-number">06</span>

            <div>
                <h5>Suivi commercial</h5>
                <p>Responsable et origine de l'opération</p>
            </div>

        </div>

        <div class="row g-3">

            <div class="col-md-6">

                <label class="form-label">
                    Agent commercial
                    <span class="text-danger">*</span>
                </label>

                <select
                    name="user_id"
                    class="form-select @error('user_id') is-invalid @enderror"
                    required>

                    @foreach($users as $user)

                        <option
                            value="{{ $user->id }}"
                            {{ old('user_id', $transaction->user_id ?? auth()->id()) == $user->id ? 'selected' : '' }}>

                            {{ $user->name }}

                        </option>

                    @endforeach

                </select>

                @error('user_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Rendez-vous d'origine
                </label>

                <select
                    name="appointment_id"
                    id="appointment_id"
                    class="form-select @error('appointment_id') is-invalid @enderror">

                    <option value="">Aucun rendez-vous</option>

                    @foreach($appointments as $appointment)

                        <option
                            value="{{ $appointment->id }}"
                            data-client-id="{{ $appointment->client_id }}"
                            data-property-id="{{ $appointment->property_id }}"
                            {{ old('appointment_id', $transaction->appointment_id ?? '') == $appointment->id ? 'selected' : '' }}>

                            {{ $appointment->reference }}
                            — {{ $appointment->client->full_name ?? '-' }}
                            — {{ $appointment->property->reference ?? '-' }}

                        </option>

                    @endforeach

                </select>

                @error('appointment_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="col-12">

                <label class="form-label">
                    Notes internes
                </label>

                <textarea
                    name="notes"
                    rows="4"
                    maxlength="5000"
                    class="form-control"
                    placeholder="Informations commerciales complémentaires...">{{ old('notes', $transaction->notes ?? '') }}</textarea>

            </div>

        </div>

    </section>


    {{-- Paiement complet : uniquement en modification --}}
    @if($isEditing)

        <section class="transaction-section">

            <div class="section-heading">

                <span class="section-number">07</span>

                <div>
                    <h5>Suivi du paiement final</h5>
                    <p>Informations historiques de la transaction</p>
                </div>

            </div>

            <label class="form-label">
                Date de paiement complet
            </label>

            <input
                type="date"
                name="payment_completed_at"
                class="form-control @error('payment_completed_at') is-invalid @enderror"
                value="{{ old(
                    'payment_completed_at',
                    $transaction->payment_completed_at
                        ? $transaction->payment_completed_at->format('Y-m-d')
                        : ''
                ) }}">

            @error('payment_completed_at')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

        </section>

    @endif


    {{-- Actions --}}
    <div class="transaction-actions">

        <a
            href="{{ route('transactions.index') }}"
            class="btn btn-outline-secondary">

            Annuler

        </a>

        <button type="submit" class="btn btn-add">

            <i class="bi bi-check-circle"></i>

            {{ $isEditing ? 'Enregistrer les modifications' : 'Créer le dossier' }}

        </button>

    </div>

</div>


<style>

.transaction-form-fields {
    --emerald: #1F4739;
    --gold: #C9A227;
    --line: #E4E4DE;
    --muted: #6B756E;
    color: #1C2420;
}

.transaction-section {
    padding: 25px 0;
    border-bottom: 1px solid var(--line);
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 22px;
}

.section-number {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 10px;
    background: #F3EEDC;
    color: var(--emerald);
    font-weight: 700;
}

.section-heading h5 {
    margin: 0;
    color: var(--emerald);
    font-weight: 700;
}

.section-heading p {
    margin: 4px 0 0;
    color: var(--muted);
    font-size: .82rem;
}

.operation-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.operation-card {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    text-align: left;
    transition: .2s ease;
}

.operation-card i {
    font-size: 1.5rem;
    color: var(--emerald);
}

.operation-card strong {
    color: var(--emerald);
}

.operation-card span {
    font-size: .82rem;
    color: var(--muted);
}

.operation-card.active {
    border: 2px solid var(--emerald);
    background: #F5F8F6;
}

.selection-preview,
.property-preview {
    padding: 18px;
    background: #F7F8F6;
    border: 1px solid var(--line);
    border-radius: 12px;
}

.selection-preview {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.preview-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    background: #E9F0EB;
    color: var(--emerald);
    border-radius: 10px;
    font-size: 1.2rem;
}

.preview-content {
    flex: 1;
    min-width: 0;
}

.preview-details {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
    color: var(--muted);
    font-size: .82rem;
}

.preview-tag {
    color: var(--emerald);
    font-size: .75rem;
    font-weight: 700;
}

.preview-label,
.property-preview-grid span {
    color: var(--muted);
    font-size: .75rem;
}

.property-preview-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.property-preview-grid div {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.property-preview-grid strong {
    font-size: .88rem;
    color: var(--emerald);
}

.transaction-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding-top: 24px;
}

.transaction-actions .btn {
    border-radius: 999px;
    padding: 11px 24px;
}

@media(max-width:768px) {

    .operation-options {
        grid-template-columns: 1fr;
    }

    .property-preview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .transaction-actions {
        flex-direction: column-reverse;
    }

    .transaction-actions .btn {
        width: 100%;
    }

}

</style>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const clientSelect = document.getElementById('client_id');
    const propertySelect = document.getElementById('property_id');
    const appointmentSelect = document.getElementById('appointment_id');

    const statusInput = document.getElementById('transaction_status');

    const salePriceInput = document.getElementById('sale_price');

    const clientPreview = document.getElementById('buyer-preview');
    const propertyPreview = document.getElementById('property-preview');

    const reservationSection = document.getElementById('reservation-section');

    function money(value) {

        const number = parseFloat(value);

        if (!Number.isFinite(number)) {
            return '—';
        }

        return new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(number);

    }

    function updateClientPreview() {

        const option = clientSelect?.selectedOptions[0];

        if (!option || !option.value) {
            clientPreview?.classList.add('d-none');
            return;
        }

        const fields = {
            'buyer-name': option.dataset.name,
            'buyer-phone': option.dataset.phone,
            'buyer-email': option.dataset.email,
            'buyer-city': option.dataset.city,
            'buyer-address': option.dataset.address
        };

        Object.entries(fields).forEach(([id, value]) => {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '—';
            }

        });

        clientPreview?.classList.remove('d-none');

    }


    function updatePropertyPreview(updateSalePrice = false) {

        const option = propertySelect?.selectedOptions[0];

        if (!option || !option.value) {

            propertyPreview?.classList.add('d-none');

            document.getElementById('initial-price-input').value = '';

            return;

        }

        const fields = {
            'property-title': option.dataset.title,
            'property-reference': option.dataset.reference,
            'property-project': option.dataset.project,
            'property-phase': option.dataset.phase,
            'property-type': option.dataset.type,
            'property-surface': option.dataset.surface
                ? option.dataset.surface + ' m²'
                : '—'
        };

        Object.entries(fields).forEach(([id, value]) => {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value || '—';
            }

        });

        const status = option.dataset.status || '';

        const statusLabel = document.getElementById('property-status');

        if (statusLabel) {

            const labels = {
                available: 'Disponible',
                reserved: 'Réservé',
                sold: 'Vendu'
            };

            statusLabel.textContent = labels[status] || status;

        }

        const price = option.dataset.price || '';

        document.getElementById('initial-price-input').value =
            price ? money(price) : '';

        document.getElementById('property-initial-price').textContent =
            price ? money(price) : '—';

        if (
            updateSalePrice
            && salePriceInput
            && !salePriceInput.dataset.userEdited
        ) {

            salePriceInput.value = price;

        }

        propertyPreview?.classList.remove('d-none');

        updateDiscount();

    }


    function updateDiscount() {

        const option = propertySelect?.selectedOptions[0];

        const initial = parseFloat(option?.dataset.price || 0);

        const negotiated = parseFloat(salePriceInput?.value || 0);

        const output = document.getElementById('discount-preview');

        if (!output || !initial || !salePriceInput.value) {

            if (output) {
                output.value = '—';
            }

            return;

        }

        const difference = initial - negotiated;

        if (difference > 0) {

            output.value = money(difference) + ' (Réduction)';

        } else if (difference < 0) {

            output.value = money(Math.abs(difference)) + ' (Majoration)';

        } else {

            output.value = 'Aucune réduction';

        }

    }


    function updateReservationSection() {

        const status = statusInput?.value || '';

        const visible = [
            'reservation',
            'contrat_signe',
            'paiement',
            'vendu'
        ].includes(status);

        reservationSection?.classList.toggle('d-none', !visible);

        document.querySelectorAll('[data-operation]').forEach(button => {

            button.classList.toggle(
                'active',
                button.dataset.operation === status
            );

        });

    }


    clientSelect?.addEventListener('change', updateClientPreview);

    propertySelect?.addEventListener('change', function () {

        updatePropertyPreview(true);

    });

    salePriceInput?.addEventListener('input', function () {

        this.dataset.userEdited = 'true';

        updateDiscount();

    });


    appointmentSelect?.addEventListener('change', function () {

        const option = this.selectedOptions[0];

        if (option?.dataset.clientId) {

            clientSelect.value = option.dataset.clientId;

            clientSelect.dispatchEvent(new Event('change'));

        }

        if (option?.dataset.propertyId) {

            propertySelect.value = option.dataset.propertyId;

            propertySelect.dispatchEvent(new Event('change'));

        }

    });


    document.querySelectorAll('[data-operation]').forEach(button => {

        button.addEventListener('click', function () {

            statusInput.value = this.dataset.operation;

            updateReservationSection();

        });

    });


    // Initialisation lors du chargement ou du retour après validation.

    updateClientPreview();
    updatePropertyPreview(false);
    updateDiscount();
    updateReservationSection();

});

</script> -->