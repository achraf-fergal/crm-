@php($category = $documentCategory ?? ($category ?? null))

@csrf

<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Nom <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $category?->name ?? '') }}">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Slug</label>
        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror"
               value="{{ old('slug', $category?->slug ?? '') }}">
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Ordre</label>
        <input type="number" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $category?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 mb-3 d-flex align-items-center">
        <div class="form-check form-switch mt-4">
            <input type="checkbox" name="status" class="form-check-input" id="statusSwitch" value="1"
                {{ old('status', $category?->status ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="statusSwitch">Actif</label>
        </div>
    </div>

    <div class="col-md-12 mb-4">
        <label class="form-label fw-semibold">Description</label>
        <textarea name="description" rows="4" class="form-control">{{ old('description', $category?->description ?? '') }}</textarea>
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-circle"></i> {{ isset($category) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>
