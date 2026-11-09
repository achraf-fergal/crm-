@csrf

<div class="row">

    {{-- Référence --}}
    @if(isset($client))
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Référence

        </label>

        <input
            type="text"
            class="form-control"
            value="{{ $client->reference }}"
            readonly>

    </div>
    @endif


    {{-- Statut --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Statut <span class="text-danger">*</span>
        </label>

        <select
            name="status"
            class="form-select @error('status') is-invalid @enderror">

            <option value="prospect"
                {{ old('status', $client->status ?? 'prospect') == 'prospect' ? 'selected' : '' }}>
                Prospect
            </option>

            <option value="client"
                {{ old('status', $client->status ?? '') == 'client' ? 'selected' : '' }}>
                Client
            </option>

        </select>

        @error('status')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>

    {{-- Activité --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Activité
        </label>

        <div class="form-check form-switch mt-2">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                class="form-check-input @error('is_active') is-invalid @enderror"
                id="is_active"
                {{ old('is_active', $client->is_active ?? true) ? 'checked' : '' }}>

            <label class="form-check-label" for="is_active">
                Client actif
            </label>
        </div>

        @error('is_active')
            <div class="invalid-feedback d-block">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Nom --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="last_name"
            class="form-control @error('last_name') is-invalid @enderror"
            value="{{ old('last_name', $client->last_name ?? '') }}"
            placeholder="Ex : Alaoui">

        @error('last_name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Prénom --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Prénom <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="first_name"
            class="form-control @error('first_name') is-invalid @enderror"
            value="{{ old('first_name', $client->first_name ?? '') }}"
            placeholder="Ex : Youssef">

        @error('first_name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Téléphone --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Téléphone <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="phone"
            class="form-control @error('phone') is-invalid @enderror"
            value="{{ old('phone', $client->phone ?? '') }}"
            placeholder="Ex : 06 12 34 56 78">

        @error('phone')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Email --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Email

        </label>

        <input
            type="email"
            name="email"
            class="form-control @error('email') is-invalid @enderror"
            value="{{ old('email', $client->email ?? '') }}"
            placeholder="Ex : client@email.com">

        @error('email')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Budget --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Budget <span class="text-danger">*</span>
        </label>

        <input
            type="number"
            step="0.01"
            name="budget"
            class="form-control @error('budget') is-invalid @enderror"
            value="{{ old('budget', $client->budget ?? 0) }}">

        @error('budget')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Type de bien --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Type de bien recherché

        </label>

        <select
            name="property_type_id"
            class="form-select @error('property_type_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($propertyTypes as $type)

                <option
                    value="{{ $type->id }}"
                    {{ old('property_type_id', $client->property_type_id ?? '') == $type->id ? 'selected' : '' }}>

                    {{ $type->name }}

                </option>

            @endforeach

        </select>

        @error('property_type_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Ville --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Ville

        </label>

        <input
            type="text"
            name="city"
            class="form-control"
            value="{{ old('city', $client->city ?? '') }}"
            placeholder="Ex : Casablanca">

    </div>


    {{-- Source --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Source du prospect

        </label>

        <select
            name="client_source_id"
            class="form-select @error('client_source_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($clientSources as $source)

                <option
                    value="{{ $source->id }}"
                    {{ old('client_source_id', $client->client_source_id ?? '') == $source->id ? 'selected' : '' }}>

                    {{ $source->name }}

                </option>

            @endforeach

        </select>

        @error('client_source_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Campagne marketing --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Campagne marketing

        </label>

        <select
            name="campaign_id"
            class="form-select @error('campaign_id') is-invalid @enderror">

            <option value="">-- Sélectionner --</option>

            @foreach($campaigns as $campaign)

                <option
                    value="{{ $campaign->id }}"
                    {{ old('campaign_id', $client->campaign_id ?? '') == $campaign->id ? 'selected' : '' }}>

                    {{ $campaign->name }}

                </option>

            @endforeach

        </select>

        @error('campaign_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Adresse --}}
    <div class="col-md-12 mb-3">

        <label class="form-label fw-semibold">

            Adresse

        </label>

        <textarea
            name="address"
            rows="2"
            class="form-control"
            placeholder="Adresse du client...">{{ old('address', $client->address ?? '') }}</textarea>

    </div>


    {{-- Notes --}}
    <div class="col-md-12 mb-4">

        <label class="form-label fw-semibold">

            Notes

        </label>

        <textarea
            name="notes"
            rows="4"
            class="form-control"
            placeholder="Notes internes sur le client...">{{ old('notes', $client->notes ?? '') }}</textarea>

    </div>

</div>

<hr>

<h5 class="mb-3">
    Champs personnalisés
</h5>

<div class="row">

    @foreach($clientFields as $field)

        @php
            $value = old(
                "custom_fields.$field->id",
                isset($client)
                    ? optional(
                        $client->fieldValues
                            ->where('client_field_id', $field->id)
                            ->first()
                      )->value
                    : ''
            );
        @endphp

        <div class="col-md-6 mb-3">

            <label class="form-label fw-semibold">

                {{ $field->name }}

                @if($field->required)
                    <span class="text-danger">*</span>
                @endif

            </label>

            @switch($field->type)

                @case('number')

                    <input
                        type="number"
                        name="custom_fields[{{ $field->id }}]"
                        value="{{ $value }}"
                        class="form-control">

                @break

                @case('date')

                    <input
                        type="date"
                        name="custom_fields[{{ $field->id }}]"
                        value="{{ $value }}"
                        class="form-control">

                @break

                @case('textarea')

                    <textarea
                        name="custom_fields[{{ $field->id }}]"
                        rows="3"
                        class="form-control">{{ $value }}</textarea>

                @break

                @case('checkbox')

                    <select
                        name="custom_fields[{{ $field->id }}]"
                        class="form-select">

                        <option value="">-- Choisir --</option>

                        <option value="1"
                            {{ $value == 1 ? 'selected' : '' }}>
                            Oui
                        </option>

                        <option value="0"
                            {{ $value === "0" || $value == 0 ? 'selected' : '' }}>
                            Non
                        </option>

                    </select>

                @break

                @case('select')

                    <select
                        name="custom_fields[{{ $field->id }}]"
                        class="form-select">

                        <option value="">-- Choisir --</option>

                        @foreach(($field->options ?? []) as $option)

                            <option
                                value="{{ $option }}"
                                {{ $value == $option ? 'selected' : '' }}>
                                {{ $option }}
                            </option>

                        @endforeach

                    </select>

                @break

                @default

                    <input
                        type="text"
                        name="custom_fields[{{ $field->id }}]"
                        value="{{ $value }}"
                        class="form-control">

            @endswitch

        </div>

    @endforeach

</div>

<hr>

<div class="d-flex justify-content-end gap-2">

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        {{ isset($client) ? 'Mettre à jour' : 'Enregistrer' }}

    </button>

</div>