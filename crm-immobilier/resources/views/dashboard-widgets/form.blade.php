<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Nom du widget <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $widget->name ?? '') }}">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">Ordre</label>
        <input type="number" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
               value="{{ old('sort_order', $widget->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">Statut</label>
        <select name="is_active" class="form-select">
            <option value="1" {{ old('is_active', $widget->is_active ?? 1) == 1 ? 'selected' : '' }}>Actif</option>
            <option value="0" {{ old('is_active', $widget->is_active ?? 1) == 0 ? 'selected' : '' }}>Inactif</option>
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
        <select name="type" id="widget-type" class="form-select @error('type') is-invalid @enderror">
            @foreach($types as $key => $label)
                <option value="{{ $key }}" {{ old('type', $widget->type ?? '') == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Métrique <span class="text-danger">*</span></label>
        <select name="metric" id="widget-metric" class="form-select @error('metric') is-invalid @enderror">
            @foreach($metrics as $key => $label)
                <option value="{{ $key }}" data-compatible="{{ $metricTypes[$key] ?? 'kpi' }}" {{ old('metric', $widget->metric ?? '') == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('metric')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">Titre affiché</label>
        <input type="text" name="config[title]" class="form-control"
               value="{{ old('config.title', $widget->config['title'] ?? '') }}">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">Icône (classe Remixicon)</label>
        <input type="text" name="config[icon]" class="form-control"
               value="{{ old('config.icon', $widget->config['icon'] ?? '') }}" placeholder="ri-user-line">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-semibold">Couleur</label>
        <input type="color" name="config[color]" class="form-control form-control-color w-100"
               value="{{ old('config.color', $widget->config['color'] ?? '#2563EB') }}">
    </div>

    <div class="col-md-4 mb-3" id="limit-field">
        <label class="form-label fw-semibold">Limite (liste / tableau)</label>
        <input type="number" name="config[limit]" class="form-control"
               value="{{ old('config.limit', $widget->config['limit'] ?? 5) }}" min="1" max="50">
    </div>

    <div class="col-md-12 mb-4">
        <label class="form-label fw-semibold">Rôles autorisés</label>
        <div class="row">
            @foreach($roles as $role)
                <div class="col-md-4 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="roles[]" id="role_{{ $role->id }}"
                               value="{{ $role->id }}"
                               {{ isset($widget) && $widget->roles->contains($role->id) ? 'checked' : '' }}>
                        <label class="form-check-label" for="role_{{ $role->id }}">{{ $role->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
        <small class="text-muted">Si aucun rôle n'est sélectionné, le widget sera visible par tous les utilisateurs.</small>
    </div>
</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="ri-check-line me-1"></i> Enregistrer
    </button>
</div>

<script>
    const metricSelect = document.getElementById('widget-metric');
    const typeSelect = document.getElementById('widget-type');

    function updateTypeOptions() {
        const selected = metricSelect.options[metricSelect.selectedIndex];
        const compatible = selected.dataset.compatible.split(',');

        Array.from(typeSelect.options).forEach(option => {
            option.disabled = !compatible.includes(option.value);
        });

        if (!compatible.includes(typeSelect.value)) {
            typeSelect.value = compatible[0];
        }
    }

    metricSelect.addEventListener('change', updateTypeOptions);
    updateTypeOptions();
</script>
