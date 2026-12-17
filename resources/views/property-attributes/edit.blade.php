@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Modifier un attribut')

@section('content')
@php
    $selectedType = old('data_type', $attribute->data_type);
    $selectedTypeIds = collect(old('property_type_ids', $attribute->propertyTypes->pluck('id')->all()))->map(fn ($id) => (string) $id)->all();
    $defaultAliases = old('aliases_text', collect($attribute->aliases ?? [])->reject(fn ($alias) => $alias === $attribute->column_name)->implode("\n"));
@endphp
<div class="container-fluid py-4">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1">{{ $attribute->column_name }}</h2>
            <p class="text-muted font-monospace mb-0">{{ $attribute->column_key }} · {{ $attribute->status }} · {{ $attribute->is_active ? 'actif' : 'inactif' }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('property-attributes.show', $attribute) }}">Retour aux détails</a>
    </div>
    <form method="POST" action="{{ route('property-attributes.update', $attribute) }}" class="card border-0 shadow-sm" data-attribute-form>
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="column-name">Nom de l’attribut</label>
                    <input id="column-name" class="form-control" name="column_name" value="{{ old('column_name', $attribute->column_name) }}" maxlength="255" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="data-type">Type de donnée</label>
                    <select id="data-type" class="form-select" name="data_type" data-type-select required>
                        @foreach(['boolean' => 'Booléen (Oui / Non)', 'integer' => 'Entier', 'decimal' => 'Décimal', 'text' => 'Texte', 'select' => 'Liste de choix (select)'] as $typeValue => $typeLabel)
                            <option value="{{ $typeValue }}" @selected($selectedType === $typeValue)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @if($attribute->values_count > 0)
                        <div class="form-text">Type verrouillé : {{ $attribute->values_count }} valeur(s) utilisent cette définition.</div>
                    @endif
                    <div class="form-text" data-type-hint="boolean" @if($selectedType !== 'boolean') hidden @endif>Affiche Oui / Non et conserve les valeurs vides comme NULL.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Description métier</label>
                    <textarea id="description" class="form-control" name="description" rows="3" maxlength="3000" required>{{ old('description', $attribute->description) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="aliases">Aliases (optionnels, un par ligne)</label>
                    <textarea id="aliases" class="form-control" name="aliases_text" rows="4">{{ $defaultAliases }}</textarea>
                </div>
                <div class="col-md-6" data-unit-wrapper @if(!in_array($selectedType, ['integer', 'decimal'], true)) hidden @endif>
                    <label class="form-label" for="unit">Unité (optionnelle)</label>
                    <input id="unit" class="form-control" name="unit" value="{{ old('unit', $attribute->unit) }}" maxlength="40" placeholder="Ex. m², mois, DH">
                </div>
                <div class="col-12">
                    <div class="small text-muted mb-2">
                        <strong>Types applicables :</strong>
                        {{ $selectedTypeIds === [] ? 'Tous les types de biens' : $propertyTypes->whereIn('id', $selectedTypeIds)->pluck('name')->implode(', ') }}
                    </div>
                    <details class="border rounded p-3">
                        <summary class="fw-semibold" style="cursor:pointer;">Paramètres avancés</summary>
                        <div class="row g-3 pt-3">
                            <div class="col-md-6">
                                @include('property-attributes._property-types-selector', [
                                    'propertyTypes' => $propertyTypes,
                                    'selectedTypeIds' => $selectedTypeIds,
                                    'idPrefix' => 'edit',
                                ])
                            </div>
                            <div class="col-md-6">
                                <strong class="d-block mb-2">Visibilités indépendantes</strong>
                                @foreach(['is_public' => 'Visible sur les pages publiques', 'is_filterable' => 'Filtrable par recherche SQL', 'is_semantic' => 'Éligible à la recherche sémantique', 'is_chatbot_visible' => 'Visible par le chatbot'] as $field => $label)
                                    <div class="form-check">
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <input id="{{ $field }}" class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked((string) old($field, (int) $attribute->{$field}) === '1')>
                                        <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                                <div class="form-text mt-2">La modification des réglages de visibilité n'approuve pas et n'active pas l'attribut.</div>
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <span>Statut de revue : <strong>{{ $attribute->status }}</strong> · État actif : <strong>{{ $attribute->is_active ? 'oui' : 'non' }}</strong></span>
            <div class="d-flex gap-2">
                <a class="btn btn-light" href="{{ route('property-attributes.show', $attribute) }}">Annuler</a>
                <button class="btn btn-primary">Enregistrer les métadonnées</button>
            </div>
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
