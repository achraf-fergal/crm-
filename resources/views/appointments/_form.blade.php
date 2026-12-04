@csrf

<div class="row">

    {{-- Référence --}}
    @if(isset($appointment))
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Référence
        </label>

        <input
            type="text"
            class="form-control"
            value="{{ $appointment->reference }}"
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
            class="form-select @error('client_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($clients as $client)

                <option
                    value="{{ $client->id }}"
                    {{ old('client_id',$appointment->client_id ?? '')==$client->id ? 'selected' : '' }}>

                    {{ $client->full_name }}
                    @if(isset($client->status) && $client->status == 'prospect') (Prospect) @endif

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
                    {{ old('property_id',$appointment->property_id ?? '')==$property->id ? 'selected' : '' }}>

                    {{ $property->reference }}
                    @if($property->propertyStatus?->code === 'reserved') — Réservé @endif

                </option>

            @endforeach

        </select>

        @error('property_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        {{-- Avertissement bien réservé --}}
        <div id="reserved-warning" class="alert alert-warning mt-2 py-2 px-3 d-none">
            <i class="bi bi-exclamation-triangle"></i>
            Ce bien est actuellement <strong>réservé</strong>. Vous pouvez tout de même planifier une visite.
        </div>

    </div>


    {{-- Agent --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Agent <span class="text-danger">*</span>
        </label>

        <select
            name="user_id"
            class="form-select @error('user_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($users as $user)

                <option
                    value="{{ $user->id }}"
                    {{ old('user_id',$appointment->user_id ?? '')==$user->id ? 'selected' : '' }}>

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


    {{-- Date --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date <span class="text-danger">*</span>
        </label>

        <input
            type="date"
            name="appointment_date"
            class="form-control @error('appointment_date') is-invalid @enderror"
            value="{{ old('appointment_date',isset($appointment)?$appointment->appointment_date->format('Y-m-d'):'') }}">

        @error('appointment_date')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Heure début --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Heure début <span class="text-danger">*</span>
        </label>

        <input
            type="time"
            name="start_time"
            class="form-control @error('start_time') is-invalid @enderror"
            value="{{ old('start_time',$appointment->start_time ?? '') }}">

        @error('start_time')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Heure fin --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Heure fin
        </label>

        <input
            type="time"
            name="end_time"
            class="form-control @error('end_time') is-invalid @enderror"
            value="{{ old('end_time',$appointment->end_time ?? '') }}">

        @error('end_time')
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
                'Planifié',
                'Confirmé',
                'Effectué',
                'Reporté',
                'Annulé'
            ] as $status)

                <option
                    value="{{ $status }}"
                    {{ old('status',$appointment->status ?? 'Planifié')==$status?'selected':'' }}>

                    {{ $status }}

                </option>

            @endforeach

        </select>

        @error('status')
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
            class="form-control">{{ old('notes',$appointment->notes ?? '') }}</textarea>

    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        {{ isset($appointment) ? 'Mettre à jour' : 'Enregistrer' }}

    </button>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const select = document.getElementById('property_id');
    const warning = document.getElementById('reserved-warning');

    function checkStatus() {
        const selected = select.options[select.selectedIndex];
        const status = selected ? selected.dataset.status : null;

        if (status == 2) {
            warning.classList.remove('d-none');
        } else {
            warning.classList.add('d-none');
        }
    }

    select.addEventListener('change', checkStatus);

    checkStatus();

});
</script>