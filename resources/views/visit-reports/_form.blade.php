@csrf

<div class="row">

    {{-- Rendez-vous --}}
    <div class="col-md-12 mb-3">

        <label class="form-label fw-semibold">
            Rendez-vous <span class="text-danger">*</span>
        </label>

        @if(isset($visitReport))

            <input
                type="text"
                class="form-control"
                value="{{ $visitReport->appointment->reference }} — {{ $visitReport->appointment->client->full_name }} ({{ $visitReport->appointment->property->reference }})"
                readonly>

            <input
                type="hidden"
                name="appointment_id"
                value="{{ $visitReport->appointment_id }}">

        @else

            <select
                name="appointment_id"
                class="form-select @error('appointment_id') is-invalid @enderror">

                <option value="">-- Sélectionner un rendez-vous --</option>

                @foreach($appointments as $appointment)

                    <option
                        value="{{ $appointment->id }}"
                        {{ old('appointment_id', $selectedAppointmentId ?? '') == $appointment->id ? 'selected' : '' }}>

                        {{ $appointment->reference }} — {{ $appointment->client->full_name }}
                        ({{ $appointment->property->reference }}) —
                        {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('d/m/Y') }}

                    </option>

                @endforeach

            </select>

        @endif

        @error('appointment_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Client présent --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Client présent <span class="text-danger">*</span>
        </label>

        <select
            name="client_present"
            class="form-select @error('client_present') is-invalid @enderror">

            <option value="1"
                {{ old('client_present', isset($visitReport) ? (int) $visitReport->client_present : 1) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('client_present', isset($visitReport) ? (int) $visitReport->client_present : 1) == 0 ? 'selected' : '' }}>
                Non
            </option>

        </select>

        @error('client_present')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Niveau d'intérêt --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Niveau d'intérêt <span class="text-danger">*</span>
        </label>

        <select
            name="interest_level"
            class="form-select @error('interest_level') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach(['Très intéressé', 'Intéressé', 'À réfléchir', 'Pas intéressé'] as $level)

                <option
                    value="{{ $level }}"
                    {{ old('interest_level', $visitReport->interest_level ?? '') == $level ? 'selected' : '' }}>

                    {{ $level }}

                </option>

            @endforeach

        </select>

        @error('interest_level')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Date de relance --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date de relance
        </label>

        <input
            type="date"
            name="follow_up_date"
            class="form-control @error('follow_up_date') is-invalid @enderror"
            value="{{ old('follow_up_date', isset($visitReport->follow_up_date) ? $visitReport->follow_up_date->format('Y-m-d') : '') }}">

        @error('follow_up_date')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Prochaine action --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Prochaine action
        </label>

        <input
            type="text"
            name="next_action"
            class="form-control @error('next_action') is-invalid @enderror"
            value="{{ old('next_action', $visitReport->next_action ?? '') }}"
            placeholder="Ex : Rappeler le client, envoyer un devis...">

        @error('next_action')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Commentaires --}}
    <div class="col-md-12 mb-4">

        <label class="form-label fw-semibold">
            Commentaires
        </label>

        <textarea
            name="comments"
            rows="4"
            class="form-control @error('comments') is-invalid @enderror"
            placeholder="Impressions du client, remarques sur la visite...">{{ old('comments', $visitReport->comments ?? '') }}</textarea>

        @error('comments')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">

    <a href="{{ route('visit-reports.index') }}"
       class="btn btn-secondary">
        Annuler
    </a>

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        {{ isset($visitReport) ? 'Mettre à jour' : 'Enregistrer' }}

    </button>

</div>