<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>
        <input type="text"
               name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $paymentMethod->name ?? '') }}"
               placeholder="Ex : Virement">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Couleur
        </label>
        <div class="input-group">
            <input type="color"
                   name="color"
                   class="form-control @error('color') is-invalid @enderror"
                   value="{{ old('color', $paymentMethod->color ?? '#6B756E') }}"
                   style="max-width:60px; padding:4px; height:42px;">
            <input type="text"
                   class="form-control"
                   value="{{ old('color', $paymentMethod->color ?? '#6B756E') }}"
                   readonly>
        </div>
        @error('color')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Ordre d'affichage
        </label>
        <input type="number"
               name="sort_order"
               class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $paymentMethod->sort_order ?? 0) }}"
               min="0">
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Statut
        </label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="1" {{ old('status', $paymentMethod->status ?? 1) == 1 ? 'selected' : '' }}>Actif</option>
            <option value="0" {{ old('status', $paymentMethod->status ?? 1) == 0 ? 'selected' : '' }}>Inactif</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label fw-semibold">
            Description
        </label>
        <textarea name="description"
                  rows="3"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="Description du mode de paiement...">{{ old('description', $paymentMethod->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <a href="{{ route('payment-methods.index') }}" class="btn btn-secondary">Annuler</a>
    <button type="submit" class="btn btn-add">
        <i class="bi bi-check-circle"></i>
        {{ isset($paymentMethod) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>
