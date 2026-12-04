<div class="row">

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Nom <span class="text-danger">*</span>
        </label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $newsletter->name ?? '') }}"
               placeholder="Ex : Newsletter juillet 2026">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Objet <span class="text-danger">*</span>
        </label>
        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror"
               value="{{ old('subject', $newsletter->subject ?? '') }}"
               placeholder="Ex : Découvrez nos nouveaux programmes">
        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label fw-semibold">
            Contenu <span class="text-danger">*</span>
        </label>
        <textarea name="content" rows="10" class="form-control @error('content') is-invalid @enderror"
                  placeholder="Rédigez le contenu de votre newsletter...">{{ old('content', $newsletter->content ?? '') }}</textarea>
        @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label fw-semibold">
            <i class="bi bi-funnel"></i> Filtres des destinataires
        </label>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Audience</label>
        <select name="filters[audience]" class="form-select @error('filters.audience') is-invalid @enderror">
            @foreach($audiences as $key => $label)
                <option value="{{ $key }}" {{ old('filters.audience', $newsletter->filters['audience'] ?? 'all') == $key ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('filters.audience')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Statut client</label>
        <select name="filters[status]" class="form-select @error('filters.status') is-invalid @enderror">
            <option value="">Tous</option>
            <option value="prospect" {{ old('filters.status', $newsletter->filters['status'] ?? '') == 'prospect' ? 'selected' : '' }}>Prospect</option>
            <option value="client" {{ old('filters.status', $newsletter->filters['status'] ?? '') == 'client' ? 'selected' : '' }}>Client</option>
        </select>
        @error('filters.status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Type de bien</label>
        <select name="filters[property_type_id]" class="form-select @error('filters.property_type_id') is-invalid @enderror">
            <option value="">Tous</option>
            @foreach($propertyTypes as $type)
                <option value="{{ $type->id }}" {{ old('filters.property_type_id', $newsletter->filters['property_type_id'] ?? '') == $type->id ? 'selected' : '' }}>
                    {{ $type->name }}
                </option>
            @endforeach
        </select>
        @error('filters.property_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Campagne</label>
        <select name="filters[campaign_id]" class="form-select @error('filters.campaign_id') is-invalid @enderror">
            <option value="">Toutes</option>
            @foreach($campaigns as $campaign)
                <option value="{{ $campaign->id }}" {{ old('filters.campaign_id', $newsletter->filters['campaign_id'] ?? '') == $campaign->id ? 'selected' : '' }}>
                    {{ $campaign->name }}
                </option>
            @endforeach
        </select>
        @error('filters.campaign_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Source</label>
        <select name="filters[source_id]" class="form-select @error('filters.source_id') is-invalid @enderror">
            <option value="">Toutes</option>
            @foreach($sources as $source)
                <option value="{{ $source->id }}" {{ old('filters.source_id', $newsletter->filters['source_id'] ?? '') == $source->id ? 'selected' : '' }}>
                    {{ $source->name }}
                </option>
            @endforeach
        </select>
        @error('filters.source_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-2 mb-3">
        <label class="form-label">Budget min</label>
        <input type="number" step="0.01" name="filters[budget_min]" class="form-control @error('filters.budget_min') is-invalid @enderror"
               value="{{ old('filters.budget_min', $newsletter->filters['budget_min'] ?? '') }}">
        @error('filters.budget_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-2 mb-3">
        <label class="form-label">Budget max</label>
        <input type="number" step="0.01" name="filters[budget_max]" class="form-control @error('filters.budget_max') is-invalid @enderror"
               value="{{ old('filters.budget_max', $newsletter->filters['budget_max'] ?? '') }}">
        @error('filters.budget_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

</div>

<hr>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('newsletters.index') }}" class="btn btn-secondary">Annuler</a>

    <div class="d-flex gap-2">
        <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
            <i class="bi bi-save"></i> Enregistrer le brouillon
        </button>

        @if(!isset($newsletter) || $newsletter->canBeSent())
            <button type="submit" name="action" value="send_now" class="btn btn-success">
                <i class="bi bi-send"></i> Envoyer maintenant
            </button>

            <button type="submit" name="action" value="schedule" class="btn btn-info">
                <i class="bi bi-calendar"></i> Programmer
            </button>
        @endif
    </div>
</div>
