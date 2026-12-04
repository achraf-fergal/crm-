<div class="row">

    {{-- Référence --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Référence <span class="text-danger">*</span>
        </label>

        @if(!auth()->user()->hasRole('Commercial'))
<input type="text" name="reference" class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference', $project->reference ?? '') }}" placeholder="Ex : PRJ-0001">
@elseif(isset($project))
<input type="text" class="form-control" value="{{ $project->reference }}" readonly>
@else
<div class="form-control bg-light">La référence sera générée automatiquement.</div>
@endif

        @error('reference')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Nom du projet --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Nom du projet <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="label"
            class="form-control @error('label') is-invalid @enderror"
            value="{{ old('label', $project->label ?? '') }}"
            placeholder="Ex : Résidence Al Andalous">

        @error('label')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Date d'ouverture --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Date d'ouverture
        </label>

        <input
            type="date"
            name="opening_date"
            class="form-control @error('opening_date') is-invalid @enderror"
            value="{{ old('opening_date', isset($project) ? $project->opening_date?->format('Y-m-d') : '') }}">

        @error('opening_date')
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
            class="form-control @error('city') is-invalid @enderror"
            value="{{ old('city', $project->city ?? '') }}"
            placeholder="Ex : Casablanca">

        @error('city')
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

        <input
            type="text"
            name="address"
            class="form-control @error('address') is-invalid @enderror"
            value="{{ old('address', $project->address ?? '') }}"
            placeholder="Adresse complète du projet">

        @error('address')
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
                {{ old('status', $project->status ?? 1) == 1 ? 'selected' : '' }}>
                Actif
            </option>

            <option value="0"
                {{ old('status', $project->status ?? 1) == 0 ? 'selected' : '' }}>
                Inactif
            </option>

        </select>

    </div>


    {{-- Publication --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Publié sur le portail
        </label>

        <select
            name="is_published"
            class="form-select">

            <option value="1"
                {{ old('is_published', $project->is_published ?? 0) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('is_published', $project->is_published ?? 0) == 0 ? 'selected' : '' }}>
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
            value="{{ old('published_at', isset($project) ? $project->published_at?->format('Y-m-d\TH:i') : '') }}">

        @error('published_at')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Mis en avant --}}
    <div class="col-md-6 mb-3">

        <label class="form-label fw-semibold">
            Mis en avant
        </label>

        <select
            name="is_featured"
            class="form-select">

            <option value="1"
                {{ old('is_featured', $project->is_featured ?? 0) == 1 ? 'selected' : '' }}>
                Oui
            </option>

            <option value="0"
                {{ old('is_featured', $project->is_featured ?? 0) == 0 ? 'selected' : '' }}>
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
            placeholder="Description du projet...">{{ old('description', $project->description ?? '') }}</textarea>

        @error('description')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror

    </div>


    {{-- Images du projet --}}
    <div class="col-md-12 mb-4">

        <h5 class="mb-3">
            Photos du projet
        </h5>

        @if(isset($project) && $project->images->isNotEmpty())

            <div class="row mb-3" id="existing-images">

                @foreach($project->images as $image)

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

    </div>


    @unless(auth()->user()->hasRole('Commercial'))
    {{-- Agents responsables --}}
    <div class="col-md-12 mb-4">

        <label class="form-label fw-semibold">
            Agents responsables
        </label>

        <div class="row">
            @forelse(\App\Models\User::role('Commercial')->orderBy('name')->get() as $agent)
                <div class="col-md-4 mb-2">
                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="agent_ids[]"
                            value="{{ $agent->id }}"
                            id="agent_{{ $agent->id }}"
                            {{ isset($project) && $project->agents->contains($agent->id) ? 'checked' : '' }}>
                        <label class="form-check-label" for="agent_{{ $agent->id }}">
                            {{ $agent->name }}
                        </label>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <span class="text-muted">Aucun agent disponible.</span>
                </div>
            @endforelse
        </div>

        @error('agent_ids')
            <div class="invalid-feedback d-block">
                {{ $message }}
            </div>
        @enderror

    </div>
    @endunless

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
