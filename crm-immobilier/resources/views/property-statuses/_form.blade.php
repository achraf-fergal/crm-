<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $propertyStatus->name ?? '') }}"
               placeholder="Ex : Disponible">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Code <span class="text-danger">*</span>
            @if(isset($propertyStatus))
                <small class="text-muted">(non modifiable)</small>
            @endif
        </label>
        @if(isset($propertyStatus))
            <input type="text"
                   class="form-control code-lock"
                   value="{{ $propertyStatus->code }}"
                   disabled>
        @else
            <input type="text"
                   name="code"
                   class="form-control @error('code') is-invalid @enderror"
                   value="{{ old('code', $propertyStatus->code ?? '') }}"
                   placeholder="Ex : available">
        @endif
        @error('code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Couleur
        </label>
        <div class="input-group">
            <input type="color"
                   name="color"
                   class="form-control @error('color') is-invalid @enderror"
                   value="{{ old('color', $propertyStatus->color ?? '#6B7280') }}"
                   style="max-width:60px; padding:4px; height:42px;">
            <input type="text"
                   class="form-control"
                   value="{{ old('color', $propertyStatus->color ?? '#6B7280') }}"
                   readonly>
        </div>
        @error('color')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Icône
        </label>
        <input type="text"
               name="icon"
               class="form-control @error('icon') is-invalid @enderror"
               value="{{ old('icon', $propertyStatus->icon ?? '') }}"
               placeholder="Ex : ri-check-line">
        @error('icon')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">
            Ordre d'affichage
        </label>
        <input type="number"
               name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $propertyStatus->sort_order ?? 0) }}"
               min="0">
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Par défaut
        </label>
        <select name="is_default" class="form-select @error('is_default') is-invalid @enderror">
            <option value="1" {{ old('is_default', $propertyStatus->is_default ?? 0) == 1 ? 'selected' : '' }}>Oui</option>
            <option value="0" {{ old('is_default', $propertyStatus->is_default ?? 0) == 0 ? 'selected' : '' }}>Non</option>
        </select>
        <small class="text-muted">Le statut par défaut est appliqué aux nouveaux biens.</small>
        @error('is_default')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Actif
        </label>
        <select name="active" class="form-select @error('active') is-invalid @enderror">
            <option value="1" {{ old('active', $propertyStatus->active ?? 1) == 1 ? 'selected' : '' }}>Actif</option>
            <option value="0" {{ old('active', $propertyStatus->active ?? 1) == 0 ? 'selected' : '' }}>Inactif</option>
        </select>
        @error('active')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <a href="{{ route('property-statuses.index') }}" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-add">
        <i class="bi bi-check-circle"></i>
        {{ isset($propertyStatus) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>
