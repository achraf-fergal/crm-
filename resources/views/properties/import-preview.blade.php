@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Aperçu de l’import')
@section('content')
<div class="container py-4">
    <h1 class="h3 mb-3">Aperçu de l'import des biens</h1>
    <p>Mode : <strong>{{ $preview['mode'] === 'update' ? 'Mise à jour' : 'Création' }}</strong>
        @if($preview['phase_required'])
            · Tranche Maquette : <strong>{{ $preview['phase']?->project?->label }} — {{ $preview['phase']?->name }}</strong>
        @endif
        · Ligne d'en-tête : {{ $preview['header_row'] ?? 'non détectée' }}
    </p>

    @if($preview['parse_errors'] !== [])
        <div class="alert alert-danger"><strong>Le fichier ne peut pas être importé.</strong><ul class="mb-0">@foreach($preview['parse_errors'] as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card mb-3">
        <div class="card-header"><strong>Colonnes reconnues</strong></div>
        <div class="card-body d-flex flex-wrap gap-2">
            @forelse($preview['mapped_headers'] as $mapping)
                <span class="badge text-bg-light">{{ $mapping['source'] }} → {{ $mapping['field'] }}</span>
            @empty
                <span class="text-muted">Aucune colonne reconnue.</span>
            @endforelse
        </div>
    </section>

    @if($preview['unknown_headers'] !== [])
        <section class="card mb-3 border-warning">
            <div class="card-header">Colonnes inconnues</div>
            <div class="card-body">
                <p>Ces colonnes seront proposées au dictionnaire Admin. Aucune propriété ne sera enregistrée tant que leurs définitions ne seront pas approuvées.</p>
                @foreach($preview['unknown_headers'] as $unknown)
                    <div><strong>{{ $unknown['source'] }}</strong> · Exemples : {{ implode(', ', $unknown['samples']) ?: 'aucune valeur' }}</div>
                @endforeach
            </div>
        </section>
    @endif

    <p>{{ $preview['valid_count'] }} ligne(s) sans erreur de prévisualisation · {{ $preview['invalid_count'] }} ligne(s) à vérifier.</p>
    <div class="alert alert-info">
        @if($preview['unknown_headers'] !== [])
            <strong>Unknown columns will be submitted to an Admin for review.</strong>
            No properties will be imported now. The preview contains {{ $preview['valid_count'] }} valid row(s) and {{ $preview['invalid_count'] }} invalid row(s); invalid rows will not be imported.
        @else
            <strong>{{ $preview['valid_count'] }} valid row(s)</strong> will be imported.
            <strong>{{ $preview['invalid_count'] }} invalid row(s)</strong> will be skipped and will not be imported.
        @endif
    </div>
    <div class="table-responsive card mb-3">
        <table class="table table-sm table-striped mb-0">
            <thead><tr><th>Ligne</th><th>Référence</th><th>Titre</th><th>Projet</th><th>Tranche</th><th>Type</th><th>Surface</th><th>Dynamic attributes</th><th>Validation</th></tr></thead>
            <tbody>
            @forelse($preview['rows'] as $row)
                <tr>
                    <td>{{ $row['number'] }}</td><td>{{ $row['reference'] }}</td><td>{{ $row['title'] }}</td><td>{{ $row['project'] }}</td><td>{{ $row['phase'] }}</td><td>{{ $row['type'] }}</td><td>{{ $row['surface'] }}</td>
                    <td>@forelse($row['dynamic_values'] as $dynamic)<div><strong>{{ $dynamic['source'] }}</strong> ({{ $dynamic['column_key'] }} · {{ $dynamic['label'] }}): {{ $dynamic['value'] }}@if($dynamic['error']) <span class="text-danger">— {{ $dynamic['error'] }}</span>@endif</div>@empty<span class="text-muted">—</span>@endforelse</td>
                    <td>@if($row['errors'] === [])<span class="text-success">Prête</span>@else<ul class="mb-0">@foreach($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>@endif</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-muted">Aucune ligne à afficher.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex gap-2">
        @if($canConfirm)
            <form method="POST" action="{{ route('properties.import') }}">
                @csrf
                <input type="hidden" name="preview_token" value="{{ $token }}">
                <button class="btn btn-primary">{{ $preview['unknown_headers'] !== [] ? 'Submit columns for Admin review' : 'Confirm import' }}</button>
            </form>
        @endif
        <a href="{{ route('properties.index') }}" class="btn btn-outline-secondary">Annuler</a>
    </div>
</div>
@endsection
