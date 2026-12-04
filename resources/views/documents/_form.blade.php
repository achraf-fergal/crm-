@csrf

@if(isset($document))
    @method('PUT')
@endif

<div class="row">

    {{-- Type de parent --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Type de parent <span class="text-danger">*</span></label>
        <select name="documentable_type" id="documentable_type" class="form-select @error('documentable_type') is-invalid @enderror"
            {{ isset($document) ? 'disabled' : '' }}>
            <option value="">Choisir...</option>
            <option value="App\Models\Client" {{ old('documentable_type', $preselected['type'] ?? ($document->documentable_type ?? '')) == 'App\Models\Client' ? 'selected' : '' }}>Client / Prospect</option>
            <option value="App\Models\Property" {{ old('documentable_type', $preselected['type'] ?? ($document->documentable_type ?? '')) == 'App\Models\Property' ? 'selected' : '' }}>Bien immobilier</option>
            <option value="App\Models\Transaction" {{ old('documentable_type', $preselected['type'] ?? ($document->documentable_type ?? '')) == 'App\Models\Transaction' ? 'selected' : '' }}>Transaction</option>
            <option value="App\Models\Appointment" {{ old('documentable_type', $preselected['type'] ?? ($document->documentable_type ?? '')) == 'App\Models\Appointment' ? 'selected' : '' }}>Rendez-vous / Visite</option>
            <option value="App\Models\Project" {{ old('documentable_type', $preselected['type'] ?? ($document->documentable_type ?? '')) == 'App\Models\Project' ? 'selected' : '' }}>Projet immobilier</option>
        </select>
        @error('documentable_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if(isset($document))
            <input type="hidden" name="documentable_type" value="{{ $document->documentable_type }}">
            <input type="hidden" name="documentable_id" value="{{ $document->documentable_id }}">
        @endif
    </div>

    {{-- Élément parent --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Élément parent <span class="text-danger">*</span></label>
        <select name="documentable_id" id="documentable_id" class="form-select @error('documentable_id') is-invalid @enderror"
            {{ isset($document) ? 'disabled' : '' }}>
            <option value="">Choisir d'abord un type</option>
            @if(isset($document) && $document->documentable_type === \App\Models\Project::class)
                <option value="{{ $document->documentable_id }}" selected>{{ $document->documentable?->reference }} — {{ $document->documentable?->label }}</option>
            @endif
        </select>
        @error('documentable_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Catégorie --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Catégorie <span class="text-danger">*</span></label>
        <select name="document_category_id" class="form-select @error('document_category_id') is-invalid @enderror">
            <option value="">Choisir une catégorie...</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ old('document_category_id', $document->document_category_id ?? '') == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('document_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Titre --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Titre <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
               value="{{ old('title', $document->title ?? '') }}">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Fichier --}}
    <div class="col-md-12 mb-3">
        <label class="form-label fw-semibold">Fichier @if(!isset($document))<span class="text-danger">*</span>@endif</label>
        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror">
        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Formats acceptés : PDF, JPG, PNG, DOC, DOCX, XLS, XLSX, TXT. Max 10 Mo.</div>
        @if(isset($document) && $document->original_name)
            <div class="mt-2 small text-muted">
                <i class="bi bi-paperclip"></i> Fichier actuel : <strong>{{ $document->original_name }}</strong> ({{ $document->humanReadableSize() }})
            </div>
        @endif
    </div>

    {{-- Notes --}}
    <div class="col-md-12 mb-4">
        <label class="form-label fw-semibold">Notes</label>
        <textarea name="notes" rows="3" class="form-control">{{ old('notes', $document->notes ?? '') }}</textarea>
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-circle"></i> {{ isset($document) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>
