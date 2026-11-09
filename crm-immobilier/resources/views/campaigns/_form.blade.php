<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $campaign->name ?? '') }}"
               placeholder="Ex : Résidence Atlas - Été 2026">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Référence
        </label>
        <input type="text"
               class="form-control"
               value="{{ old('reference', $campaign->reference ?? 'Générée automatiquement') }}"
               disabled>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Type <span class="text-danger">*</span>
        </label>
        <select name="type" class="form-select @error('type') is-invalid @enderror">
            @foreach(\App\Models\Campaign::$types as $key => $label)
                <option value="{{ $key }}" {{ old('type', $campaign->type ?? '') == $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Canal <span class="text-danger">*</span>
        </label>
        <select name="channel" class="form-select @error('channel') is-invalid @enderror">
            @foreach(\App\Models\Campaign::$channels as $key => $label)
                <option value="{{ $key }}" {{ old('channel', $campaign->channel ?? '') == $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('channel')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Statut <span class="text-danger">*</span>
        </label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            @foreach(\App\Models\Campaign::$statuses as $key => $label)
                <option value="{{ $key }}" {{ old('status', $campaign->status ?? 'draft') == $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Budget (MAD) <span class="text-danger">*</span>
        </label>
        <input type="number"
               name="budget"
               step="0.01"
               min="0"
               class="form-control @error('budget') is-invalid @enderror"
               value="{{ old('budget', isset($campaign) ? number_format($campaign->budget, 2, '.', '') : '0.00') }}"
               placeholder="0.00">
        @error('budget')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Date de début
        </label>
        <input type="date"
               name="start_date"
               class="form-control @error('start_date') is-invalid @enderror"
               value="{{ old('start_date', isset($campaign) ? $campaign->start_date?->format('Y-m-d') : '') }}">
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Date de fin
        </label>
        <input type="date"
               name="end_date"
               class="form-control @error('end_date') is-invalid @enderror"
               value="{{ old('end_date', isset($campaign) ? $campaign->end_date?->format('Y-m-d') : '') }}">
        @error('end_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Audience cible
        </label>
        <input type="text"
               name="target_audience"
               class="form-control @error('target_audience') is-invalid @enderror"
               value="{{ old('target_audience', $campaign->target_audience ?? '') }}"
               placeholder="Ex : Prospects intéressés par les villas">
        @error('target_audience')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            URL de destination
        </label>
        <input type="url"
               name="landing_url"
               class="form-control @error('landing_url') is-invalid @enderror"
               value="{{ old('landing_url', $campaign->landing_url ?? '') }}"
               placeholder="https://...">
        @error('landing_url')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label fw-semibold">
            Description
        </label>
        <textarea name="description"
                  rows="4"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Description de la campagne...">{{ old('description', $campaign->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <a href="{{ route('campaigns.index') }}" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-add">
        <i class="bi bi-check-circle"></i>
        {{ isset($campaign) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>
