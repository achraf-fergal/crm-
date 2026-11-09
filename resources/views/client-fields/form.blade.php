<div class="row">

    {{-- Nom --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $clientField->name ?? '') }}"
            placeholder="Ex : Profession">

        @error('name')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Slug --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Slug <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $clientField->slug ?? '') }}"
            placeholder="Ex : profession">

        @error('slug')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Type --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Type du champ <span class="text-danger">*</span>
        </label>

        <select
            id="field_type"
            name="type"
            class="form-select @error('type') is-invalid @enderror">

            <option value="">Sélectionner</option>

            <option value="text"
                {{ old('type', $clientField->type ?? '') == 'text' ? 'selected' : '' }}>
                Texte
            </option>

            <option value="textarea"
                {{ old('type', $clientField->type ?? '') == 'textarea' ? 'selected' : '' }}>
                Zone de texte
            </option>

            <option value="number"
                {{ old('type', $clientField->type ?? '') == 'number' ? 'selected' : '' }}>
                Nombre
            </option>

            <option value="date"
                {{ old('type', $clientField->type ?? '') == 'date' ? 'selected' : '' }}>
                Date
            </option>

            <option value="email"
                {{ old('type', $clientField->type ?? '') == 'email' ? 'selected' : '' }}>
                Email
            </option>

            <option value="phone"
                {{ old('type', $clientField->type ?? '') == 'phone' ? 'selected' : '' }}>
                Téléphone
            </option>

            <option value="select"
                {{ old('type', $clientField->type ?? '') == 'select' ? 'selected' : '' }}>
                Liste déroulante
            </option>

            <option value="checkbox"
                {{ old('type', $clientField->type ?? '') == 'checkbox' ? 'selected' : '' }}>
                Case à cocher
            </option>

        </select>

        @error('type')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Ordre --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Ordre d'affichage
        </label>

        <input
            type="number"
            name="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $clientField->sort_order ?? 0) }}">

        @error('sort_order')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Options --}}
    <div class="col-md-12 mb-3" id="options-box" style="display:none;">

        <label class="form-label fw-semibold">
            Options
        </label>

        <textarea
            name="options"
            rows="4"
            class="form-control @error('options') is-invalid @enderror"
            placeholder="Ex :
Appartement
Villa
Terrain
Local commercial">{{ old('options', isset($clientField) && is_array($clientField->options) ? implode("\n",$clientField->options) : '') }}</textarea>

        <small class="text-muted">
            Une option par ligne.
        </small>

        @error('options')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Obligatoire --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Champ obligatoire
        </label>

        <select
            name="required"
            class="form-select">

            <option value="0"
                {{ old('required',$clientField->required ?? 0)==0 ? 'selected':'' }}>
                Non
            </option>

            <option value="1"
                {{ old('required',$clientField->required ?? 0)==1 ? 'selected':'' }}>
                Oui
            </option>

        </select>

    </div>


    {{-- Statut --}}
    <div class="col-md-6 mb-4">

        <label class="form-label fw-semibold">
            Statut
        </label>

        <select
            name="status"
            class="form-select">

            <option value="1"
                {{ old('status',$clientField->status ?? 1)==1 ? 'selected':'' }}>
                Actif
            </option>

            <option value="0"
                {{ old('status',$clientField->status ?? 1)==0 ? 'selected':'' }}>
                Inactif
            </option>

        </select>

    </div>

</div>

<hr>

<div class="d-flex justify-content-end">

    <button
        type="submit"
        class="btn btn-add">

        <i class="bi bi-check-circle"></i>

        Enregistrer

    </button>

</div>

<script>

const typeSelect = document.getElementById('field_type');

const optionsBox = document.getElementById('options-box');

function toggleOptions()
{
    if(typeSelect.value === 'select')
    {
        optionsBox.style.display='block';
    }
    else
    {
        optionsBox.style.display='none';
    }
}

typeSelect.addEventListener('change', toggleOptions);

toggleOptions();

</script>