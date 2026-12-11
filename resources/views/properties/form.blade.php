<div class="row">

    {{-- Référence --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Référence <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="reference"
            class="form-control @error('reference') is-invalid @enderror"
            value="{{ old('reference', $property->reference ?? '') }}"
            placeholder="Ex : APP-0001">

        @error('reference')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <div class="mt-3">
            <label for="maquette_reference" class="form-label fw-semibold">Référence Maquette</label>
            <input id="maquette_reference" type="text" name="maquette_reference"
                   class="form-control @error('maquette_reference') is-invalid @enderror"
                   value="{{ old('maquette_reference', $property->maquette_reference ?? '') }}"
                   maxlength="100" pattern="[A-Za-z0-9_-]+" autocomplete="off"
                   placeholder="Optionnel (Ex : {{ $property->reference ?? 'I101' }})">
            <div class="form-text">Identifiant exact du bien dans Maquette. Si vide, la référence du bien sera utilisée par défaut.</div>
            @error('maquette_reference')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </div>


    {{-- Titre --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Titre <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="title"
            class="form-control @error('title') is-invalid @enderror"
            value="{{ old('title', $property->title ?? '') }}"
            placeholder="Ex : Appartement haut standing">

        @error('title')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Tranche --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Tranche <span class="text-danger">*</span>
        </label>

        <select
            id="phase_id"
            name="phase_id"
            class="form-select @error('phase_id') is-invalid @enderror">

            <option value="">Sélectionner une tranche</option>

            @foreach($phases as $phase)

                <option
                    value="{{ $phase->id }}"
                    data-project-id="{{ $phase->project_id }}"
                    {{ old('phase_id',$property->phase_id ?? $selectedPhaseId ?? '') == $phase->id ? 'selected' : '' }}>

                    {{ $phase->project->label }} - {{ $phase->name }}

                </option>

            @endforeach

        </select>

        @error('phase_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

        <label for="maquette_api_connection_id" class="form-label fw-semibold mt-3">Connexion API du projet</label>
        <select id="maquette_api_connection_id" name="maquette_api_connection_id" class="form-select @error('maquette_api_connection_id') is-invalid @enderror">
            <option value="">Aucune connexion</option>
            @foreach($apiConnections as $connection)
                <option value="{{ $connection->id }}" data-project-id="{{ $connection->project_id }}"
                    {{ (string) old('maquette_api_connection_id', $property->maquette_api_connection_id ?? '') === (string) $connection->id ? 'selected' : '' }}>
                    {{ $connection->project->label }} — {{ $connection->name }} ({{ $connection->publication_status }})
                </option>
            @endforeach
        </select>
        <div class="form-text">Optionnel. Choisissez une connexion du meme projet. La reference Maquette reste independante.</div>
        @error('maquette_api_connection_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

    </div>


    {{-- Type --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Type de bien <span class="text-danger">*</span>
        </label>

        <select
            id="property_type_id"
            name="property_type_id"
            class="form-select @error('property_type_id') is-invalid @enderror">

            <option value="">Sélectionner un type</option>

            @foreach($propertyTypes as $type)

                <option
                    value="{{ $type->id }}"
                    {{ old('property_type_id',$property->property_type_id ?? '')==$type->id ? 'selected':'' }}>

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


    {{-- Surface --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Surface (m²)
        </label>

        <input
            type="number"
            step="0.01"
            name="surface"
            class="form-control @error('surface') is-invalid @enderror"
            value="{{ old('surface',$property->surface ?? '') }}">

        @error('surface')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Prix --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Prix
        </label>

        <input
            type="number"
            step="0.01"
            name="price"
            class="form-control @error('price') is-invalid @enderror"
            value="{{ old('price',$property->price ?? '') }}">

        @error('price')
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
            name="property_status_id"
            class="form-select @error('property_status_id') is-invalid @enderror">

            <option value="">Sélectionner un statut</option>

            @foreach($propertyStatuses as $status)

                <option
                    value="{{ $status->id }}"
                    {{ old('property_status_id', $property->property_status_id ?? $propertyStatuses->firstWhere('is_default', true)?->id) == $status->id ? 'selected' : '' }}>

                    {{ $status->name }}

                </option>

            @endforeach

        </select>

        @error('property_status_id')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Publication --}}
    <div class="col-md-4 mb-3">

        <label class="form-label fw-semibold">
            Publié sur le portail
        </label>

        <select
            name="is_published"
            class="form-select">

            <option value="1"
                {{ old('is_published', $property->is_published ?? 0) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('is_published', $property->is_published ?? 0) == 0 ? 'selected' : '' }}>
                Non
            </option>

        </select>

    </div>


    {{-- Date de publication --}}
    <div class="col-md-4 mb-3">

        <label class="form-label fw-semibold">
            Date de publication (optionnel)
        </label>

        <input
            type="datetime-local"
            name="published_at"
            class="form-control @error('published_at') is-invalid @enderror"
            value="{{ old('published_at', isset($property) ? $property->published_at?->format('Y-m-d\TH:i') : '') }}">

        @error('published_at')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Mis en avant --}}
    <div class="col-md-4 mb-3">

        <label class="form-label fw-semibold">
            Mis en avant
        </label>

        <select
            name="is_featured"
            class="form-select">

            <option value="1"
                {{ old('is_featured', $property->is_featured ?? 0) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('is_featured', $property->is_featured ?? 0) == 0 ? 'selected' : '' }}>
                Non
            </option>

        </select>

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
            placeholder="Description du bien...">{{ old('description',$property->description ?? '') }}</textarea>

        @error('description')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>

</div>

<hr>

<h5 class="mb-3">
    Photos du bien
</h5>

@if(isset($property) && $property->images->isNotEmpty())

<div class="row mb-3" id="existing-images">

    @foreach($property->images as $image)

    <div class="col-md-3 mb-3" id="existing-image-{{ $image->id }}">

        <div class="card h-100">

            <img src="{{ $image->url }}"
                 class="card-img-top"
                 style="height:140px;object-fit:cover;"
                 alt="{{ $image->original_name }}">

            <div class="card-body p-2">

                <div class="form-check">

                    <input
                        class="form-check-input"
                        type="radio"
                        name="cover_image_id"
                        id="cover-{{ $image->id }}"
                        value="{{ $image->id }}"
                        {{ $image->is_cover ? 'checked' : '' }}>

                    <label
                        class="form-check-label small"
                        for="cover-{{ $image->id }}">
                        Image de couverture
                    </label>

                </div>

                <div class="form-check">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="delete_images[]"
                        id="del-{{ $image->id }}"
                        value="{{ $image->id }}">

                    <label
                        class="form-check-label small text-danger"
                        for="del-{{ $image->id }}">
                        Supprimer
                    </label>

                </div>

            </div>

        </div>

    </div>

    @endforeach

</div>

@endif

<div class="mb-4">

    <label class="form-label fw-semibold">
        Ajouter des photos
    </label>

    <input
        type="file"
        name="images[]"
        id="images-input"
        class="form-control @error('images.*') is-invalid @enderror"
        multiple
        accept="image/*">

    <small class="text-muted">
        Formats acceptés : jpg, png, webp — 4 Mo max par image. Vous pouvez en sélectionner plusieurs à la fois.
    </small>

    @error('images.*')
        <div class="invalid-feedback d-block">
            {{ $message }}
        </div>
    @enderror

    <div id="images-preview" class="row g-2 mt-2"></div>

</div>

<hr>

<h5 class="mb-3">
    Paramètres spécifiques
</h5>

<h5 class="mb-3">Champs Maquette synchronisés</h5>
<div class="row">
    <div class="col-md-4 mb-3"><label class="form-label" for="core-floor">Étage</label><input id="core-floor" type="number" name="floor" class="form-control" value="{{ old('floor', $property->floor ?? '') }}"></div>
    <div class="col-md-4 mb-3"><label class="form-label" for="core-surface-habitable">Surface habitable</label><input id="core-surface-habitable" type="number" step="0.01" name="surface_habitable" class="form-control" value="{{ old('surface_habitable', $property->surface_habitable ?? '') }}"></div>
    <div class="col-md-4 mb-3"><label class="form-label" for="core-surface-terrasse">Surface terrasse</label><input id="core-surface-terrasse" type="number" step="0.01" name="surface_terrasse" class="form-control" value="{{ old('surface_terrasse', $property->surface_terrasse ?? '') }}"></div>
    <div class="col-md-4 mb-3"><label class="form-label" for="core-surface-cadastrale">Surface cadastrale</label><input id="core-surface-cadastrale" type="number" step="0.01" name="surface_cadastrale" class="form-control" value="{{ old('surface_cadastrale', $property->surface_cadastrale ?? '') }}"></div>
    <div class="col-md-4 mb-3"><label class="form-label" for="core-id-gesimo">ID GESIMO</label><input id="core-id-gesimo" type="text" name="id_gesimo" class="form-control" value="{{ old('id_gesimo', $property->id_gesimo ?? '') }}"></div>
    @foreach(['has_2d' => 'Plan 2D', 'has_3d' => 'Plan 3D'] as $field => $label)
        @php
            $coreFlag = old($field, $property->{$field} ?? null);
        @endphp
        <div class="col-md-4 mb-3"><label class="form-label" for="core-{{ $field }}">{{ $label }}</label><select id="core-{{ $field }}" name="{{ $field }}" class="form-select"><option value="" @selected($coreFlag === null || $coreFlag === '')>Inconnu</option><option value="1" @selected($coreFlag === true || (string) $coreFlag === '1')>Oui</option><option value="0" @selected($coreFlag === false || (string) $coreFlag === '0')>Non</option></select></div>
    @endforeach
</div>

@if(isset($propertyAttributes) && $propertyAttributes->isNotEmpty())
    <div class="row" id="approved-property-attributes">
        @foreach($propertyAttributes as $attribute)
            @php
                $applicableTypes = $attribute->propertyTypes->pluck('id')->all();
                $attributeValue = old('attributes.'.$attribute->column_key, $currentAttributeValues[$attribute->column_key] ?? '');
            @endphp
            <div class="col-md-6 mb-3 approved-attribute" data-property-types="{{ json_encode($applicableTypes) }}">
                <label class="form-label fw-semibold" for="attribute-{{ $attribute->id }}">{{ $attribute->column_name }}</label>
                @if($attribute->data_type === 'boolean')
                    <select class="form-select" id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->column_key }}]">
                        <option value="">—</option>
                        <option value="1" @selected($attributeValue === true || (string) $attributeValue === '1')>Oui</option>
                        <option value="0" @selected($attributeValue === false || (string) $attributeValue === '0')>Non</option>
                    </select>
                @elseif($attribute->data_type === 'select')
                    <select class="form-select" id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->column_key }}]">
                        <option value="">—</option>
                        @foreach($attribute->options->where('is_active', true) as $option)
                            <option value="{{ $option->option_value }}" @selected((string) $attributeValue === $option->option_value)>{{ $option->option_label }}</option>
                        @endforeach
                    </select>
                @else
                    <input class="form-control" id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->column_key }}]" value="{{ $attributeValue }}" type="{{ in_array($attribute->data_type, ['integer', 'decimal'], true) ? 'number' : 'text' }}" @if($attribute->data_type === 'decimal') step="any" @elseif($attribute->data_type === 'integer') step="1" @endif>
                @endif
            </div>
        @endforeach
    </div>
@endif

<div
    id="dynamic-fields"
    data-property-types="{{ json_encode(
        $propertyTypes->map(function ($type) {
            return [
                'id' => $type->id,
                'fields' => $type->fields,
            ];
        })->values()
    ) }}"
    data-old-values="{{ json_encode(old('dynamic_fields', $property->dynamic_fields ?? [])) }}"
    data-core-headings="{{ json_encode(\App\Support\PropertyCoreAttributeMap::headings()) }}"
    data-eav-headings="{{ json_encode($propertyAttributes->flatMap(fn ($attribute) => [$attribute->column_key, $attribute->column_name, ...($attribute->aliases ?? [])])->values()) }}"
>
    {{-- Les champs du type de bien seront ajoutés ici avec JavaScript --}}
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
<script>



const select = document.getElementById('property_type_id');

const container = document.getElementById('dynamic-fields');
const propertyTypes = JSON.parse(container.dataset.propertyTypes || '[]');
const oldValues = JSON.parse(container.dataset.oldValues || '{}');
const coreHeadings = new Set(JSON.parse(container.dataset.coreHeadings || '[]').map(normalizeHeading));
const approvedEavHeadings = new Set(JSON.parse(container.dataset.eavHeadings || '[]').map(normalizeHeading));

function normalizeHeading(value) {
    return String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
}


function renderFields(typeId)
{

    container.innerHTML='';

    const type = propertyTypes.find(t => t.id == typeId);

    if(!type || !type.fields){

        return;

    }

    Object.entries(type.fields).forEach(([name,fieldType])=>{

        if (coreHeadings.has(normalizeHeading(name)) || approvedEavHeadings.has(normalizeHeading(name))) return;

        let input='';

        let value = oldValues[name] ?? '';

        switch(fieldType){

            case 'integer':

                input=`<input type="number"
                        class="form-control"
                        name="dynamic_fields[${name}]"
                        value="${value}">`;

            break;

            case 'decimal':

                input=`<input type="number"
                        step="0.01"
                        class="form-control"
                        name="dynamic_fields[${name}]"
                        value="${value}">`;

            break;

            case 'boolean':

                input=`
                <select
                    class="form-select"
                    name="dynamic_fields[${name}]">

                    <option value="1" ${value==1?'selected':''}>Oui</option>

                    <option value="0" ${value==0?'selected':''}>Non</option>

                </select>`;

            break;

            default:

                input=`<input type="text"
                        class="form-control"
                        name="dynamic_fields[${name}]"
                        value="${value}">`;

        }

        container.insertAdjacentHTML('beforeend',`

            <div class="mb-3">

                <label class="form-label fw-semibold">

                    ${name}

                </label>

                ${input}

            </div>

        `);

    });

}


select.addEventListener('change',function(){

    renderFields(this.value);
    document.querySelectorAll('.approved-attribute').forEach(function (field) {
        const applicable = JSON.parse(field.dataset.propertyTypes || '[]');
        field.hidden = applicable.length > 0 && !applicable.map(String).includes(String(select.value));
        field.querySelectorAll('input, select, textarea').forEach(input => input.disabled = field.hidden);
    });

});


if(select.value){

    renderFields(select.value);
    document.querySelectorAll('.approved-attribute').forEach(function (field) {
        const applicable = JSON.parse(field.dataset.propertyTypes || '[]');
        field.hidden = applicable.length > 0 && !applicable.map(String).includes(String(select.value));
        field.querySelectorAll('input, select, textarea').forEach(input => input.disabled = field.hidden);
    });

}


// Aperçu des nouvelles photos sélectionnées

const phaseSelect = document.getElementById('phase_id');
const connectionSelect = document.getElementById('maquette_api_connection_id');
function filterApiConnections() {
    const phase = phaseSelect.options[phaseSelect.selectedIndex];
    const projectId = phase?.dataset.projectId || '';
    Array.from(connectionSelect.options).forEach(option => {
        if (!option.value) return;
        const visible = option.dataset.projectId === projectId;
        option.hidden = !visible;
        option.disabled = !visible;
        if (!visible && option.selected) connectionSelect.value = '';
    });
}
phaseSelect.addEventListener('change', filterApiConnections);
filterApiConnections();

document.getElementById('images-input').addEventListener('change', function(e){

    const preview = document.getElementById('images-preview');

    preview.innerHTML = '';

    Array.from(e.target.files).forEach(file => {

        const reader = new FileReader();

        reader.onload = function(event){

            preview.insertAdjacentHTML('beforeend', `
                <div class="col-md-3">
                    <div class="card">
                        <img src="${event.target.result}"
                             class="card-img-top"
                             style="height:120px;object-fit:cover;">
                        <div class="card-body p-2">
                            <small class="text-muted">${file.name}</small>
                        </div>
                    </div>
                </div>
            `);

        };

        reader.readAsDataURL(file);

    });

});

</script>
