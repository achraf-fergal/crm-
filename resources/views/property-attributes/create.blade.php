@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Nouvel attribut')

@section('content')
<div class="container-fluid py-4">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="h4 mb-1">Créer une définition</h2><p class="text-muted mb-0">La définition sera ajoutée à la file de revue, inactive et non approuvée.</p></div><a class="btn btn-outline-secondary" href="{{ route('property-attributes.index') }}">Retour à la liste</a></div>

    <form method="POST" action="{{ route('property-attributes.store') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="column-key">Clé stable</label><input id="column-key" class="form-control font-monospace" name="column_key" value="{{ old('column_key') }}" pattern="[a-z][a-z0-9_]*" maxlength="120" required><div class="form-text">Une fois créée, cette clé ne peut plus être modifiée.</div></div>
                <div class="col-md-4"><label class="form-label" for="column-name">Nom affiché / heading Excel</label><input id="column-name" class="form-control" name="column_name" value="{{ old('column_name') }}" maxlength="255" required></div>
                <div class="col-md-4"><label class="form-label" for="data-type">Type</label><select id="data-type" class="form-select" name="data_type" required>@foreach(['boolean', 'integer', 'decimal', 'text', 'select'] as $type)<option value="{{ $type }}" @selected(old('data_type', 'text') === $type)>{{ $type }}</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label" for="description">Description métier</label><textarea id="description" class="form-control" name="description" rows="3" maxlength="3000" required>{{ old('description') }}</textarea></div>
                <div class="col-md-4"><label class="form-label" for="unit">Unité</label><input id="unit" class="form-control" name="unit" value="{{ old('unit') }}" maxlength="40" placeholder="Ex. m², année"></div>
                <div class="col-md-4"><label class="form-label" for="aliases">Aliases (un par ligne)</label><textarea id="aliases" class="form-control" name="aliases_text" rows="4">{{ old('aliases_text') }}</textarea></div>
                <div class="col-md-4"><label class="form-label" for="options">Options initiales du select (valeur = libellé, une par ligne)</label><textarea id="options" class="form-control" name="options_text" rows="4">{{ old('options_text') }}</textarea><div class="form-text">Ajoutez des libellés distincts après création si la valeur de stockage doit différer.</div></div>
                <div class="col-md-6"><label class="form-label" for="property-types">Types de bien applicables</label><select id="property-types" class="form-select" name="property_type_ids[]" multiple size="5">@foreach($propertyTypes as $type)<option value="{{ $type->id }}" @selected(in_array((string) $type->id, old('property_type_ids', []), true))>{{ $type->name }}</option>@endforeach</select><div class="form-text">Aucune sélection signifie tous les types.</div></div>
                <div class="col-md-6"><div class="border rounded p-3 h-100"><strong class="d-block mb-2">Visibilité demandée</strong><p class="small text-muted">Ces réglages sont indépendants et n'approuvent ni n'activent l'attribut.</p>
                    @foreach(['is_public' => 'Visible sur les pages publiques', 'is_filterable' => 'Filtrable par recherche SQL', 'is_semantic' => 'Éligible à la recherche sémantique', 'is_chatbot_visible' => 'Visible par le chatbot'] as $field => $label)<div class="form-check"><input type="hidden" name="{{ $field }}" value="0"><input id="{{ $field }}" class="form-check-input" type="checkbox" name="{{ $field }}" value="1" @checked((string) old($field, '0') === '1')><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>@endforeach
                </div></div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2"><a class="btn btn-light" href="{{ route('property-attributes.index') }}">Annuler</a><button class="btn btn-primary">Créer en attente de revue</button></div>
    </form>
</div>
@endsection
