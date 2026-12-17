@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Nouvel attribut')

@section('content')
@php
    $selectedType = old('data_type', 'text');
    $selectedTypeIds = collect(old('property_type_ids', []))->map(fn ($id) => (string) $id)->all();
@endphp
<div class="container-fluid py-4">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1">Créer une définition</h2>
            <p class="text-muted mb-0">La définition sera ajoutée à la file de revue, inactive et non approuvée.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('property-attributes.index') }}">Retour à la liste</a>
    </div>

    <form method="POST" action="{{ route('property-attributes.store') }}" class="card border-0 shadow-sm" data-attribute-form>
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="column-key">Clé stable</label>
                    <input id="column-key" class="form-control font-monospace" name="column_key" value="{{ old('column_key') }}" pattern="[a-z][a-z0-9_]*" maxlength="120" required>
                    <div class="form-text">Une fois créée, cette clé ne peut plus être modifiée.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="column-name">Nom de l’attribut</label>
                    <input id="column-name" class="form-control" name="column_name" value="{{ old('column_name') }}" maxlength="255" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="data-type">Type de donnée</label>
                    <select id="data-type" class="form-select" name="data_type" data-type-select required>
                        @foreach(['boolean' => 'Booléen (Oui / Non)', 'integer' => 'Entier', 'decimal' => 'Décimal', 'text' => 'Texte', 'select' => 'Liste de choix (select)'] as $typeValue => $typeLabel)
                            <option value="{{ $typeValue }}" @selected($selectedType === $typeValue)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" data-type-hint="boolean" @if($selectedType !== 'boolean') hidden @endif>Affiche Oui / Non et conserve les valeurs vides comme NULL.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Description métier</label>
                    <textarea id="description" class="form-control" name="description" rows="3" maxlength="3000" required>{{ old('description') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="aliases">Aliases (optionnels, un par ligne)</label>
                    <textarea id="aliases" class="form-control" name="aliases_text" rows="4">{{ old('aliases_text') }}</textarea>
                </div>
                <div class="col-md-6" data-unit-wrapper @if(!in_array($selectedType, ['integer', 'decimal'], true)) hidden @endif>
                    <label class="form-label" for="unit">Unité (optionnelle)</label>
                    <input id="unit" class="form-control" name="unit" value="{{ old('unit') }}" maxlength="40" placeholder="Ex. m², année">
                </div>
                <div class="col-md-6" data-select-options-wrapper @if($selectedType !== 'select') hidden @endif>
                    <label class="form-label" for="options">Options initiales du select (valeur = libellé, une par ligne)</label>
                    <textarea id="options" class="form-control" name="options_text" rows="4">{{ old('options_text') }}</textarea>
                    <div class="form-text">Ajoutez des libellés distincts après création si la valeur de stockage doit différer.</div>
                </div>
                <div class="col-12">
                    <div class="small text-muted mb-2"><strong>Types applicables :</strong> Tous les types de biens (par défaut)</div>
                    <details class="border rounded p-3">
                        <summary class="fw-semibold" style="cursor:pointer;">Paramètres avancés</summary>
                        <div class="row g-3 pt-3">
                            <div class="col-md-6">
                                @include('property-attributes._property-types-selector', [
                                    'propertyTypes' => $propertyTypes,
                                    'selectedTypeIds' => $selectedTypeIds,
                                    'idPrefix' => 'create',
                                ])
                            </div>
                            <div class="col-md-6">
                                <strong class="d-block mb-2">Visibilité demandée</strong>
                                <p class="small text-muted">Ces réglages sont indépendants et n'approuvent ni n'activent l'attribut.</p>
                                @foreach(['is_public' => 'Visible sur les pages publiques', 'is_filterable' => 'Filtrable par recherche SQL', 'is_semantic' => 'Éligible à la recherche sémantique', 'is_chatbot_visible' => 'Visible par le chatbot'] as $field => $label)
                                    <div class="form-check">
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <input id="{{ $field }}" class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked((string) old($field, '0') === '1')>
                                        <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a class="btn btn-light" href="{{ route('property-attributes.index') }}">Annuler</a>
            <button class="btn btn-primary">Créer en attente de revue</button>
        </div>
    </form>
</div>
<script>
document.querySelectorAll('[data-attribute-form]').forEach(function (form) {
    var select = form.querySelector('[data-type-select]');
    if (!select) return;
    var sync = function () {
        var val = select.value;
        var unitWrap = form.querySelector('[data-unit-wrapper]');
        if (unitWrap) unitWrap.hidden = (val !== 'integer' && val !== 'decimal');
        var selectWrap = form.querySelector('[data-select-options-wrapper]');
        if (selectWrap) selectWrap.hidden = (val !== 'select');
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
