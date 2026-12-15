@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration des biens')
@section('page-title', 'Attributs dynamiques')

@section('content')
<div class="container-fluid py-4">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h4 mb-1">Gestion des attributs de biens</h2>
            <p class="text-muted mb-0">Les définitions sont des métadonnées EAV. Leur création n'ajoute aucune colonne SQLite.</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge text-bg-warning">{{ $pendingCount }} en attente de revue</span>
            <a class="btn btn-primary" href="{{ route('property-attributes.create') }}"><i class="ri-add-line me-1"></i>Nouvel attribut</a>
        </div>
    </div>

    <form method="GET" action="{{ route('property-attributes.index') }}" class="card card-body border-0 shadow-sm mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-lg-5"><label class="form-label" for="attribute-search">Recherche</label><input id="attribute-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou column_key"></div>
            <div class="col-md-4 col-lg-3"><label class="form-label" for="attribute-status">Statut de revue</label><select id="attribute-status" name="status" class="form-select"><option value="">Tous</option>@foreach(['pending_review' => 'En attente', 'approved' => 'Approuvé', 'disabled' => 'Désactivé', 'rejected' => 'Rejeté'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4 col-lg-2"><label class="form-label" for="attribute-type">Type de donnée</label><select id="attribute-type" name="data_type" class="form-select"><option value="">Tous</option>@foreach(['boolean', 'integer', 'decimal', 'text', 'select'] as $type)<option value="{{ $type }}" @selected(($filters['data_type'] ?? '') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="col-md-4 col-lg-2 d-flex gap-2"><button class="btn btn-outline-primary">Filtrer</button><a class="btn btn-outline-secondary" href="{{ route('property-attributes.index') }}">Effacer</a></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Attribut</th><th>Revue</th><th>Actif</th><th>Type</th><th>Visibilités</th><th>Applicabilité</th><th>Valeurs</th><th></th></tr></thead>
                <tbody>
                @forelse($attributes as $attribute)
                    @php($excelContext = $excelReviewContext->get($attribute->id))
                    <tr>
                        <td><a class="fw-semibold text-decoration-none" href="{{ route('property-attributes.show', $attribute) }}">{{ $attribute->column_name }}</a><div class="small text-muted font-monospace">{{ $attribute->column_key }}</div>
                            @if($attribute->status === 'pending_review')<div class="small text-warning-emphasis">Source heading: {{ $attribute->column_name }}</div>@endif
                            @if($excelContext)<div class="small text-muted mt-1">{{ $excelContext['row_count'] ?? 0 }} ligne(s) détectée(s) · échantillons de votre import : {{ collect($excelContext['sample_values'] ?? [])->implode(', ') ?: 'aucune valeur' }}</div>@endif
                        </td>
                        <td><span class="badge text-bg-{{ $attribute->status === 'approved' ? 'success' : ($attribute->status === 'pending_review' ? 'warning' : 'secondary') }}">{{ $attribute->status }}</span></td>
                        <td>{{ $attribute->is_active ? 'Oui' : 'Non' }}</td>
                        <td><span class="badge text-bg-light">{{ $attribute->data_type }}</span>@if($attribute->unit)<div class="small text-muted">{{ $attribute->unit }}</div>@endif</td>
                        <td class="small"><div>Public: {{ $attribute->is_public ? 'oui' : 'non' }}</div><div>Filtre SQL: {{ $attribute->is_filterable ? 'oui' : 'non' }}</div><div>Sémantique: {{ $attribute->is_semantic ? 'oui' : 'non' }}</div><div>Chatbot: {{ $attribute->is_chatbot_visible ? 'oui' : 'non' }}</div></td>
                        <td>{{ $attribute->propertyTypes->isEmpty() ? 'Tous les types' : $attribute->propertyTypes->pluck('name')->implode(', ') }}</td>
                        <td>{{ $attribute->values_count }}</td>
                        <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('property-attributes.show', $attribute) }}">Détails</a><a class="btn btn-sm btn-outline-primary" href="{{ route('property-attributes.edit', $attribute) }}">Modifier</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">Aucun attribut ne correspond aux filtres.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $attributes->links() }}</div>
    </div>
</div>
@endsection
