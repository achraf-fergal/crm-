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
                <div class="card border-warning shadow-sm mb-4"><div class="card-header bg-warning-subtle"><strong>Revue et approbation</strong></div><div class="card-body"><p class="small text-muted">L’approbation et l’activation sont deux actions distinctes. Les options select doivent être ajoutées ci-dessus avant approbation.</p>
                    <form method="POST" action="{{ route('property-attributes.approve', $attribute) }}">@csrf @method('PATCH')
                        <input type="hidden" name="column_name" value="{{ $attribute->column_name }}"><input type="hidden" name="description" value="{{ $attribute->description }}"><input type="hidden" name="data_type" value="{{ $attribute->data_type }}"><input type="hidden" name="unit" value="{{ $attribute->unit }}"><input type="hidden" name="aliases_text" value="{{ collect($attribute->aliases ?? [])->slice(1)->implode("\n") }}">
                        @foreach($attribute->propertyTypes as $type)<input type="hidden" name="property_type_ids[]" value="{{ $type->id }}">@endforeach
                        @foreach(['is_public', 'is_filterable', 'is_semantic', 'is_chatbot_visible'] as $flag)<input type="hidden" name="{{ $flag }}" value="{{ (int) $attribute->{$flag} }}">@endforeach
                        <button class="btn btn-success w-100">Approuver la définition</button>
                    </form>
                    <form method="POST" action="{{ route('property-attributes.reject', $attribute) }}" class="mt-2" onsubmit="return confirm('Rejeter cette définition ? Aucun attribut ne sera importé.')">@csrf @method('PATCH')<button class="btn btn-outline-danger w-100">Rejeter et conserver la trace</button></form>
                </div></div>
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
@endsection
