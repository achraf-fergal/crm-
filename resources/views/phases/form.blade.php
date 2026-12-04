<div class="row">

    {{-- Projet --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Projet <span class="text-danger">*</span>
        </label>

        <select
            name="project_id"
            class="form-select @error('project_id') is-invalid @enderror">

            <option value="">-- Sélectionner un projet --</option>

            @foreach($projects as $project)

                <option
                    value="{{ $project->id }}"
                    {{ old('project_id', $phase->project_id ?? $selectedProjectId ?? '') == $project->id ? 'selected' : '' }}>

                    {{ $project->label }}

                </option>

            @endforeach

        </select>

        @error('project_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Référence --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Référence <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="reference"
            class="form-control @error('reference') is-invalid @enderror"
            value="{{ old('reference', $phase->reference ?? '') }}"
            placeholder="Ex : TR-001">

        @error('reference')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Nom --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Nom de la tranche <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $phase->name ?? '') }}"
            placeholder="Ex : Tranche A">

        @error('name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Statut --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">

            Statut

        </label>

        <select
            name="status"
            class="form-select">

            <option value="1"
                {{ old('status', $phase->status ?? 1) == 1 ? 'selected' : '' }}>
                Actif
            </option>

            <option value="0"
                {{ old('status', $phase->status ?? 1) == 0 ? 'selected' : '' }}>
                Inactif
            </option>

        </select>

    </div>


    {{-- Publication --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Publiée sur le portail
        </label>

        <select
            name="is_published"
            class="form-select">

            <option value="1"
                {{ old('is_published', $phase->is_published ?? 0) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('is_published', $phase->is_published ?? 0) == 0 ? 'selected' : '' }}>
                Non
            </option>

        </select>

    </div>


    {{-- Date de publication --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date de publication (optionnel)
        </label>

        <input
            type="datetime-local"
            name="published_at"
            class="form-control @error('published_at') is-invalid @enderror"
            value="{{ old('published_at', isset($phase) ? $phase->published_at?->format('Y-m-d\TH:i') : '') }}">

        @error('published_at')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Description --}}
    <div class="col-md-12 mb-4">

        <label class="form-label fw-semibold">

            Description

        </label>

        <textarea
            name="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Description de la tranche...">{{ old('description', $phase->description ?? '') }}</textarea>

        @error('description')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">

  

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        Enregistrer

    </button>

</div>
