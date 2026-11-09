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
