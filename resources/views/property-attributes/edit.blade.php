@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Modifier un attribut')

@section('content')
<div class="container-fluid py-4">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="h4 mb-1">{{ $attribute->column_name }}</h2><p class="text-muted font-monospace mb-0">{{ $attribute->column_key }} · {{ $attribute->status }} · {{ $attribute->is_active ? 'actif' : 'inactif' }}</p></div><a class="btn btn-outline-secondary" href="{{ route('property-attributes.show', $attribute) }}">Retour aux détails</a></div>
    <form method="POST" action="{{ route('property-attributes.update', $attribute) }}" class="card border-0 shadow-sm">
        @csrf @method('PUT')
        <div class="card-body"><div class="row g-3">
            <div class="col-md-4"><label class="form-label">Clé stable</label><input class="form-control font-monospace" value="{{ $attribute->column_key }}" readonly><div class="form-text">La clé ne peut pas être modifiée.</div></div>
            <div class="col-md-4"><label class="form-label" for="column-name">Nom affiché / heading source</label><input id="column-name" class="form-control" name="column_name" value="{{ old('column_name', $attribute->column_name) }}" maxlength="255" required></div>
            <div class="col-md-4"><label class="form-label" for="data-type">Type de donnée</label><select id="data-type" class="form-select" name="data_type" required>@foreach(['boolean', 'integer', 'decimal', 'text', 'select'] as $type)<option value="{{ $type }}" @selected(old('data_type', $attribute->data_type) === $type)>{{ $type }}</option>@endforeach</select>@if($attribute->values_count > 0)<div class="form-text">Type verrouillé : {{ $attribute->values_count }} valeur(s) utilisent cette définition.</div>@endif</div>
            <div class="col-12"><label class="form-label" for="description">Description métier</label><textarea id="description" class="form-control" name="description" rows="3" maxlength="3000" required>{{ old('description', $attribute->description) }}</textarea></div>
            <div class="col-md-4"><label class="form-label" for="unit">Unité</label><input id="unit" class="form-control" name="unit" value="{{ old('unit', $attribute->unit) }}" maxlength="40"></div>
            <div class="col-md-4"><label class="form-label" for="aliases">Aliases (un par ligne)</label><textarea id="aliases" class="form-control" name="aliases_text" rows="5">{{ old('aliases_text', implode("\n", $attribute->aliases ?? [])) }}</textarea></div>
            <div class="col-md-4"><label class="form-label" for="property-types">Types de bien applicables</label><select id="property-types" class="form-select" name="property_type_ids[]" multiple size="5">@foreach($propertyTypes as $type)<option value="{{ $type->id }}" @selected($attribute->propertyTypes->contains('id', $type->id))>{{ $type->name }}</option>@endforeach</select><div class="form-text">Aucune sélection signifie tous les types.</div></div>
            <div class="col-12"><div class="border rounded p-3"><strong class="d-block mb-2">Visibilités indépendantes</strong>
                @foreach(['is_public' => 'Visible sur les pages publiques', 'is_filterable' => 'Filtrable par recherche SQL', 'is_semantic' => 'Éligible à la recherche sémantique', 'is_chatbot_visible' => 'Visible par le chatbot'] as $field => $label)<div class="form-check form-check-inline"><input type="hidden" name="{{ $field }}" value="0"><input id="{{ $field }}" class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked((string) old($field, (int) $attribute->{$field}) === '1')><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>@endforeach
            </div><div class="form-text mt-2">La modification des réglages de visibilité n'approuve pas et n'active pas l'attribut.</div></div>
        </div></div>
        <div class="card-footer d-flex justify-content-between"><span>Statut de revue : <strong>{{ $attribute->status }}</strong> · État actif : <strong>{{ $attribute->is_active ? 'oui' : 'non' }}</strong></span><div class="d-flex gap-2"><a class="btn btn-light" href="{{ route('property-attributes.show', $attribute) }}">Annuler</a><button class="btn btn-primary">Enregistrer les métadonnées</button></div></div>
    </form>
</div>
@endsection
