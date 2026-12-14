@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-3">Attributs des biens</h1>
    <p class="text-muted">Les nouveaux en-têtes Excel restent désactivés et exclus des recherches jusqu’à leur validation.</p>
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('warning')) <div class="alert alert-warning">{{ session('warning') }}</div> @endif
    <div class="card mb-4">
        <div class="card-header"><strong>Nouvel attribut</strong></div>
        <form method="POST" action="{{ route('property-attributes.store') }}" class="card-body">
            @csrf
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Clé stable</label><input class="form-control" name="column_key" value="{{ old('column_key') }}" pattern="[a-z][a-z0-9_]*" maxlength="120" required><small class="form-text">Minuscules, chiffres et soulignés.</small></div>
                <div class="col-md-4"><label class="form-label">Nom de colonne</label><input class="form-control" name="column_name" value="{{ old('column_name') }}" maxlength="255" required></div>
                <div class="col-md-4"><label class="form-label">Type</label><select class="form-select" name="data_type">@foreach(['boolean','integer','decimal','text','select'] as $type)<option value="{{ $type }}" @selected(old('data_type', 'text') === $type)>{{ $type }}</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" required>{{ old('description') }}</textarea></div>
                <div class="col-md-4"><label class="form-label">Unité</label><input class="form-control" name="unit" value="{{ old('unit') }}" maxlength="40"></div>
                <div class="col-md-4"><label class="form-label">Alias (un par ligne)</label><textarea class="form-control" name="aliases_text">{{ old('aliases_text') }}</textarea></div>
                <div class="col-md-4"><label class="form-label">Options Select (une par ligne)</label><textarea class="form-control" name="options_text">{{ old('options_text') }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Types de bien concernés (vide = tous)</label><select class="form-select" name="property_type_ids[]" multiple>@foreach($propertyTypes as $type)<option value="{{ $type->id }}" @selected(in_array((string) $type->id, old('property_type_ids', []), true))>{{ $type->name }}</option>@endforeach</select></div>
                <div class="col-12 d-flex gap-3 flex-wrap">
                    <label><input type="checkbox" name="is_public" value="1" @checked(old('is_public'))> Public</label>
                    <label><input type="checkbox" name="is_filterable" value="1" @checked(old('is_filterable'))> Filtrable</label>
                    <label><input type="checkbox" name="is_semantic" value="1" @checked(old('is_semantic'))> Sémantique</label>
                    <label><input type="checkbox" name="is_chatbot_visible" value="1" @checked(old('is_chatbot_visible'))> Visible chatbot</label>
                </div>
            </div>
            <button class="btn btn-primary mt-3">Créer l'attribut</button>
        </form>
    </div>
    @foreach($attributes as $attribute)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <strong>{{ $attribute->column_name }}</strong>
                <span>{{ $attribute->status }} · {{ $attribute->column_key }}</span>
            </div>
            @if($attribute->status !== 'disabled')
                <form method="POST" action="{{ route('property-attributes.approve', $attribute) }}" class="card-body">
                    @csrf @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nom affiché</label><input class="form-control" name="column_name" value="{{ old('column_name', $attribute->column_name) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Type</label><select class="form-select" name="data_type">@foreach(['boolean','integer','decimal','text','select'] as $type)<option value="{{ $type }}" @selected($attribute->data_type === $type)>{{ $type }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label">Sens métier</label><textarea class="form-control" name="description" required>{{ old('description', $attribute->description) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label">Unité</label><input class="form-control" name="unit" value="{{ old('unit', $attribute->unit) }}"></div>
                        <div class="col-md-6"><label class="form-label">Alias (un par ligne)</label><textarea class="form-control" name="aliases_text">{{ implode("\n", $attribute->aliases ?? [$attribute->column_name]) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label">Types de bien concernés (vide = tous)</label><select class="form-select" name="property_type_ids[]" multiple>@foreach($propertyTypes as $type)<option value="{{ $type->id }}" @selected($attribute->propertyTypes->contains('id', $type->id))>{{ $type->name }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label">Choix si type liste (un par ligne)</label><textarea class="form-control" name="options_text">{{ $attribute->options->where('is_active', true)->pluck('option_value')->implode("\n") }}</textarea>
                            @if(!empty($legacySelectOptionSuggestions[$attribute->id]))
                                <small class="form-text">Valeurs historiques détectées (à examiner avant de les ajouter aux choix approuvés) : {{ implode(', ', $legacySelectOptionSuggestions[$attribute->id]) }}</small>
                            @endif
                        </div>
                        <div class="col-12 d-flex gap-3">
                            <label><input type="checkbox" name="is_filterable" value="1" @checked($attribute->is_filterable)> Filtrable</label>
                            <label><input type="checkbox" name="is_public" value="1" @checked($attribute->is_public)> Afficher sur le site public</label>
                            <label><input type="checkbox" name="is_semantic" value="1" @checked($attribute->is_semantic)> Sémantique</label>
                            <label><input type="checkbox" name="is_chatbot_visible" value="1" @checked($attribute->is_chatbot_visible)> Visible chatbot</label>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-3">{{ $attribute->status === 'approved' ? 'Enregistrer les modifications' : 'Approuver' }}</button>
                </form>
            @else
                <div class="card-body d-flex justify-content-between align-items-start">
                    <div>{{ $attribute->description }}</div>
                    @if($attribute->status === 'approved')
                        <form method="POST" action="{{ route('property-attributes.disable', $attribute) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-danger btn-sm">Désactiver</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
    {{ $attributes->links() }}
</div>
@endsection
