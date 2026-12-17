@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Détail de l’attribut')

@section('content')
<div class="container-fluid py-4">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h2 class="h4 mb-1">{{ $attribute->column_name }}</h2><div class="text-muted font-monospace">{{ $attribute->column_key }}</div></div>
        <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('property-attributes.index') }}">Liste</a>@if($attribute->status !== 'rejected')<a class="btn btn-outline-primary" href="{{ route('property-attributes.edit', $attribute) }}">Modifier les métadonnées</a>@endif</div>

    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white d-flex justify-content-between"><strong>Définition</strong><span class="badge text-bg-{{ $attribute->status === 'approved' ? 'success' : ($attribute->status === 'pending_review' ? 'warning' : 'secondary') }}">{{ $attribute->status }}</span></div>

                <div class="card-body"><dl class="row mb-0">
                    <dt class="col-sm-4">Description</dt><dd class="col-sm-8">{{ $attribute->description ?: 'Description à compléter pendant la revue.' }}</dd>
                    <dt class="col-sm-4">Type / unité</dt><dd class="col-sm-8">{{ $attribute->data_type }}{{ $attribute->unit ? ' · '.$attribute->unit : '' }}</dd>
                    <dt class="col-sm-4">Aliases / heading source</dt><dd class="col-sm-8">{{ collect($attribute->aliases ?? [])->implode(', ') ?: 'Aucun alias enregistré' }}</dd>
                    <dt class="col-sm-4">Types applicables</dt><dd class="col-sm-8">{{ $attribute->propertyTypes->isEmpty() ? 'Tous les types de bien' : $attribute->propertyTypes->pluck('name')->implode(', ') }}</dd>
                    <dt class="col-sm-4">État actif</dt><dd class="col-sm-8">{{ $attribute->is_active ? 'Actif' : 'Inactif' }}</dd>
                    <dt class="col-sm-4">Public</dt><dd class="col-sm-8">{{ $attribute->is_public ? 'Oui' : 'Non' }}</dd>
                    <dt class="col-sm-4">Filtre SQL</dt><dd class="col-sm-8">{{ $attribute->is_filterable ? 'Oui' : 'Non' }}</dd>
                    <dt class="col-sm-4">Sémantique</dt><dd class="col-sm-8">{{ $attribute->is_semantic ? 'Oui' : 'Non' }}</dd>
                    <dt class="col-sm-4">Visible chatbot</dt><dd class="col-sm-8">{{ $attribute->is_chatbot_visible ? 'Oui' : 'Non' }}</dd>
                    <dt class="col-sm-4">Valeurs EAV enregistrées</dt><dd class="col-sm-8">{{ $attribute->values_count }}</dd>
                </dl></div>
            </div>

            @if($attribute->data_type === 'select')
                <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><strong>Options du select</strong><div class="small text-muted">La valeur stockée est stable. Le libellé peut être renommé.</div></div>
                    <div class="card-body">
                        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Valeur stable</th><th>Libellé affiché</th><th>Ordre</th><th></th></tr></thead><tbody>
                        @forelse($attribute->options as $option)
                            <tr><td class="font-monospace">{{ $option->option_value }}</td><td><form method="POST" action="{{ route('property-attributes.options.update', [$attribute, $option]) }}" class="d-flex gap-2">@csrf @method('PUT')<input class="form-control form-control-sm" name="option_label" value="{{ $option->option_label }}" maxlength="255" required><input class="form-control form-control-sm" style="max-width:100px" type="number" name="sort_order" value="{{ $option->sort_order }}" min="0" max="65535" required><button class="btn btn-sm btn-outline-primary">Enregistrer</button></form></td><td>{{ $option->sort_order }}</td><td><form method="POST" action="{{ route('property-attributes.options.destroy', [$attribute, $option]) }}" onsubmit="return confirm('Supprimer cette option si elle n’est pas utilisée ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Supprimer</button></form></td></tr>
                        @empty<tr><td colspan="4" class="text-muted">Aucune option définie.</td></tr>@endforelse
                        </tbody></table></div>
                        <form method="POST" action="{{ route('property-attributes.options.store', $attribute) }}" class="row g-2 align-items-end mt-3">@csrf
                            <div class="col-md-4"><label class="form-label">Valeur stable</label><input class="form-control" name="option_value" maxlength="255" required></div><div class="col-md-4"><label class="form-label">Libellé</label><input class="form-control" name="option_label" maxlength="255" required></div><div class="col-md-2"><label class="form-label">Ordre</label><input class="form-control" name="sort_order" type="number" min="0" max="65535" value="{{ $attribute->options->count() }}"></div><div class="col-md-2"><button class="btn btn-primary w-100">Ajouter</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            @if($attribute->status === 'pending_review')
                @php
                    $defaultType = old('data_type', $suggestedDataType ?? $attribute->data_type);
                    $defaultAliases = old('aliases_text', collect($attribute->aliases ?? [])->reject(fn ($alias) => $alias === $attribute->column_name)->implode("\n"));
                    $selectedTypeIds = collect(old('property_type_ids', $attribute->propertyTypes->pluck('id')->all()))->map(fn ($id) => (string) $id)->all();
                @endphp
                <div class="card border-warning shadow-sm mb-4">
                    <div class="card-header bg-warning-subtle"><strong>Revue et approbation</strong></div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">Complétez le nom, la description et le type avant d’approuver. L’approbation laisse l’attribut inactif et ne modifie pas sa visibilité publique.</p>
                        @if(!empty($reviewContext['sample_values']))
                            <div class="alert alert-light border small py-2 mb-3">
                                <strong>Exemples Excel ({{ $reviewContext['row_count'] ?? 0 }} ligne(s)) :</strong>
                                {{ implode(', ', $reviewContext['sample_values']) }}
                            </div>
                        @endif
                        <form method="POST" action="{{ route('property-attributes.approve', $attribute) }}" data-attribute-form>
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label class="form-label" for="approve-column-name">Nom de l’attribut</label>
                                <input id="approve-column-name" class="form-control" name="column_name" value="{{ old('column_name', $attribute->column_name) }}" maxlength="255" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="approve-description">Description métier</label>
                                <textarea id="approve-description" class="form-control" name="description" rows="3" maxlength="3000" required placeholder="Expliquez clairement ce que représente cet attribut pour les équipes et l’assistant.">{{ old('description', $attribute->description) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="approve-data-type">Type de donnée</label>
                                <select id="approve-data-type" class="form-select" name="data_type" data-type-select required>
                                    @foreach(['boolean' => 'Booléen (Oui / Non)', 'integer' => 'Entier', 'decimal' => 'Décimal', 'text' => 'Texte', 'select' => 'Liste de choix (select)'] as $typeValue => $typeLabel)
                                        <option value="{{ $typeValue }}" @selected($defaultType === $typeValue)>{{ $typeLabel }}</option>
                                    @endforeach
                                </select>
                                @if($suggestedDataType)
                                    <div class="form-text text-primary">Type suggéré d’après les exemples Excel : <strong>{{ $suggestedDataType }}</strong>.</div>
                                @endif
                                <div class="form-text" data-type-hint="boolean" @if($defaultType !== 'boolean') hidden @endif>Affiche Oui / Non et conserve les cellules vides comme NULL (jamais converties en Non).</div>
                                <div class="form-text" data-type-hint="select" @if($defaultType !== 'select') hidden @endif>Ajoutez au moins une option dans « Options du select » avant d’approuver.</div>
                            </div>
                            <div class="mb-3" data-unit-wrapper @if(!in_array($defaultType, ['integer', 'decimal'], true)) hidden @endif>
                                <label class="form-label" for="approve-unit">Unité (optionnelle)</label>
                                <input id="approve-unit" class="form-control" name="unit" value="{{ old('unit', $attribute->unit) }}" maxlength="40" placeholder="Ex. m², mois, DH">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="approve-aliases">Aliases (optionnels, un par ligne)</label>
                                <textarea id="approve-aliases" class="form-control" name="aliases_text" rows="3" placeholder="Ex. مسبح خاص&#10;private pool">{{ $defaultAliases }}</textarea>
                            </div>
                            <div class="mb-3 small text-muted">
                                <strong>Types applicables :</strong>
                                {{ $selectedTypeIds === [] ? 'Tous les types de biens' : $propertyTypes->whereIn('id', $selectedTypeIds)->pluck('name')->implode(', ') }}
                            </div>

                            <details class="border rounded p-2 mb-3">
                                <summary class="fw-semibold small" style="cursor:pointer;">Paramètres avancés</summary>
                                <div class="pt-3">
                                    @include('property-attributes._property-types-selector', [
                                        'propertyTypes' => $propertyTypes,
                                        'selectedTypeIds' => $selectedTypeIds,
                                        'idPrefix' => 'approve',
                                        'small' => true,
                                    ])
                                    <div class="small fw-semibold mb-1">Visibilités indépendantes</div>
                                    @foreach(['is_public' => 'Visible sur les pages publiques', 'is_filterable' => 'Filtrable par recherche SQL', 'is_semantic' => 'Éligible à la recherche sémantique', 'is_chatbot_visible' => 'Visible par le chatbot'] as $field => $label)
                                        <div class="form-check">
                                            <input type="hidden" name="{{ $field }}" value="0">
                                            <input id="approve-{{ $field }}" class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked((string) old($field, (int) $attribute->{$field}) === '1')>
                                            <label class="form-check-label small" for="approve-{{ $field }}">{{ $label }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </details>

                            <button class="btn btn-success w-100">Approuver la définition</button>
                        </form>
                        <form method="POST" action="{{ route('property-attributes.reject', $attribute) }}" class="mt-2" onsubmit="return confirm('Rejeter cette définition ? Aucun attribut ne sera importé.')">@csrf @method('PATCH')<button class="btn btn-outline-danger w-100">Rejeter et conserver la trace</button></form>
                    </div>
                </div>
            @endif

            @if($attribute->status === 'approved')
                <div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>État actif</strong></div><div class="card-body">
                    <p>{{ $attribute->is_active ? 'La définition approuvée est active.' : 'La définition approuvée est inactive.' }}</p>
                    <form method="POST" action="{{ route('property-attributes.active', $attribute) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $attribute->is_active ? 0 : 1 }}"><button class="btn {{ $attribute->is_active ? 'btn-outline-danger' : 'btn-success' }} w-100">{{ $attribute->is_active ? 'Désactiver sans changer les visibilités' : 'Activer sans changer les visibilités' }}</button></form>
                    <form
                        method="POST"
                        action="{{ route('property-attributes.disable', $attribute) }}"
                        class="mt-3"
                        onsubmit="return confirm('Archiver cette définition ? Les valeurs existantes seront conservées.')"
                    >
                        @csrf
                        @method('PATCH')

                        <button class="btn btn-outline-danger w-100">
                            Archiver la définition
                        </button>
                    </form>
                </div></div>
            @endif
            @if($attribute->status === 'rejected')
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white"><strong>Définition rejetée</strong></div>
                    <div class="card-body">
                        <p class="text-muted">Elle est conservée pour l’audit et ne sera pas résolue par l’import.</p>
                        @if(auth()->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']))
                            <form method="POST" action="{{ route('property-attributes.reopen', $attribute) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-outline-primary w-100">Rouvrir pour revue (en attente, inactif)</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
            @if($attribute->status === 'disabled')
                <div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Restauration de l’approbation</strong></div><div class="card-body"><p>La restauration ne réactive pas l’attribut.</p><form method="POST" action="{{ route('property-attributes.restore', $attribute) }}">@csrf @method('PATCH')<button class="btn btn-outline-primary w-100">Restaurer comme approuvé, inactif</button></form></div></div>
            @endif
        </div>
    </div>
</div>
<script>
document.querySelectorAll('[data-attribute-form]').forEach(function (form) {
    var select = form.querySelector('[data-type-select]');
    if (!select) return;
    var sync = function () {
        var val = select.value;
        var unitWrap = form.querySelector('[data-unit-wrapper]');
        if (unitWrap) unitWrap.hidden = (val !== 'integer' && val !== 'decimal');
        form.querySelectorAll('[data-type-hint]').forEach(function (el) {
            el.hidden = (el.getAttribute('data-type-hint') !== val);
        });
    };
    select.addEventListener('change', sync);
    sync();
});
document.querySelectorAll('[data-property-types-scope]').forEach(function (scope) {
    var list = scope.querySelector('[data-types-list]');
    var checkboxes = scope.querySelectorAll('[data-type-checkbox]');
    var syncMode = function () {
        var restricted = scope.querySelector('[data-types-mode="restricted"]')?.checked;
        if (list) list.hidden = !restricted;
        checkboxes.forEach(function (cb) {
            cb.disabled = !restricted;
            if (!restricted) cb.checked = false;
        });
    };
    scope.querySelectorAll('[data-types-mode]').forEach(function (radio) {
        radio.addEventListener('change', syncMode);
    });
    syncMode();
});
</script>
@endsection
