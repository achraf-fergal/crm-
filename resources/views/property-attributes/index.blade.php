@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h1 class="h3 mb-3">Attributs des biens</h1>
    <p class="text-muted">Les nouveaux en-têtes Excel restent désactivés et exclus des recherches jusqu’à leur validation.</p>
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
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
                        <div class="col-md-6"><label class="form-label">Choix si type liste (un par ligne)</label><textarea class="form-control" name="options_text">{{ $attribute->options->where('is_active', true)->pluck('option_value')->implode("\n") }}</textarea></div>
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
