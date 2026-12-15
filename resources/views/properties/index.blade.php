@extends('layouts.admin-pro')
@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Biens immobiliers')
@section('content')

<style>

    .property-index-page{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --card:#FFFFFF;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .property-index-page .toolbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .property-index-page .btn-add-new{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }
.property-index-page .property-status-badge {
    color: #fff;
}
    .property-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .property-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .property-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .property-index-page .form-control,
    .property-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .property-index-page .form-control:focus,
    .property-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .property-index-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
    }

    .property-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .property-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .property-index-page table{
        margin:0;
    }

    .property-index-page thead{
        background:var(--porcelain);
    }

    .property-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .property-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .property-index-page tbody tr:last-child td{
        border-bottom:none;
    }

    .property-index-page tbody tr:hover{
        background:var(--porcelain);
    }

    .property-index-page .badge{
        font-weight:600;
        font-size:.72rem;
        padding:5px 11px;
        border-radius:999px;
    }

    .property-index-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .property-index-page .badge.bg-warning{
        background:var(--gold) !important;
        color:var(--emerald) !important;
    }

    .property-index-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .property-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.8rem;
        padding:6px 10px;
    }

    .property-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .property-index-page .btn-info:hover{
        background:#fff;
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .property-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .property-index-page .btn-warning:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .property-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .property-index-page .btn-danger:hover{
        background:#8C3F2C;
        color:#fff;
    }

    .property-index-page .pagination{
        padding:16px;
        margin:0;
    }

    .property-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .property-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid property-index-page">

    <div class="toolbar">

        <div></div>

        <div class="d-flex gap-2">
            @can('properties.view')
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i> Exporter
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="{{ route('properties.export', 'csv') }}">CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('properties.export', 'xlsx') }}">Excel</a></li>
                </ul>
            </div>
            @endcan

            @can('properties.create')
            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#importPropertiesModal">
                <i class="bi bi-upload"></i> Importer
            </button>

            <a href="{{ route('properties.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau bien
            </a>
            @endcan
        </div>

    </div>

    @php
    $sortIcon = function ($field) use ($sort) {
        return str_starts_with((string) $sort, $field)
            ? (str_ends_with((string) $sort, '_asc') ? '↑' : '↓')
            : '↕';
    };
    $sortLink = function ($field, $direction = 'asc') {
        $currentSort = request('sort');
        $newDirection = ($currentSort === $field.'_asc') ? '_desc' : '_asc';
        return request()->fullUrlWithQuery(['sort' => $field.$newDirection]);
    };
    @endphp

    <div class="filters-card">

        <form action="{{ route('properties.index') }}" method="GET" class="row g-3 align-items-end">

            <div class="col-md-3">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    value="{{ $search }}"
                    placeholder="Référence ou titre...">
            </div>

            <div class="col-md-3">
                <label>Projet</label>
                <select name="project_id" class="form-select" id="projectFilter">
                    <option value="">Tous les projets</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" {{ (string) $projectId === (string) $project->id ? 'selected' : '' }}>
                            {{ $project->label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label>Tranche</label>
                <select name="phase_id" class="form-select" id="phaseFilter">
                    <option value="">Toutes les tranches</option>
                    @foreach($phases as $phase)
                        <option value="{{ $phase->id }}" data-project="{{ $phase->project_id }}" {{ (string) $phaseId === (string) $phase->id ? 'selected' : '' }}>
                            {{ $phase->project->label }} — {{ $phase->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label>Type de bien</label>
                <select name="property_type_id" class="form-select">
                    <option value="">Tous les types</option>
                    @foreach($propertyTypes as $type)
                        <option value="{{ $type->id }}" {{ (string) $propertyTypeId === (string) $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label>Statut</label>
                <select name="property_status_id" class="form-select">
                    <option value="">Tous les statuts</option>
                    @foreach($propertyStatuses as $status)
                        <option value="{{ $status->id }}" {{ (string) $propertyStatusId === (string) $status->id ? 'selected' : '' }}>
                            {{ $status->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label>Prix min</label>
                <input type="number" name="price_min" class="form-control" value="{{ $priceMin }}" placeholder="DH">
            </div>

            <div class="col-md-2">
                <label>Prix max</label>
                <input type="number" name="price_max" class="form-control" value="{{ $priceMax }}" placeholder="DH">
            </div>

            <div class="col-md-2">
                <label>Surface min</label>
                <input type="number" name="surface_min" class="form-control" value="{{ $surfaceMin }}" placeholder="m²">
            </div>

            <div class="col-md-2">
                <label>Surface max</label>
                <input type="number" name="surface_max" class="form-control" value="{{ $surfaceMax }}" placeholder="m²">
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('properties.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>

        </form>

    </div>

    @if(session('import_summary'))
        <div class="alert {{ session('import_summary.imported') > 0 ? 'alert-success' : 'alert-warning' }}" role="status">
            Importés : <strong>{{ session('import_summary.imported') }}</strong>
            · Échecs : <strong>{{ session('import_summary.failed') }}</strong>
        </div>
    @endif

    @if($errors->has('file'))
        <div class="alert alert-danger" role="alert">
            @foreach($errors->get('file') as $uploadError)
                <div>{{ $uploadError }}</div>
            @endforeach
        </div>
    @endif

    <div class="table-card">

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>
                            <a href="{{ $sortLink('reference') }}" class="text-decoration-none text-muted">ID / Réf {{ $sortIcon('reference') }}</a>
                        </th>
                        <th>Immeuble</th>
                        <th>App</th>
                        <th>Étage</th>
                        <th>Type</th>
                        <th>Sur. App</th>
                        <th>Sur. Ter</th>
                        <th>Sur. Cad</th>
                        <th>360 / Plans</th>
                        <th>
                            <a href="{{ $sortLink('price') }}" class="text-decoration-none text-muted">Prix {{ $sortIcon('price') }}</a>
                        </th>
                        <th>Statut</th>
                        <th width="120" class="text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($properties as $property)

                        <tr>
                            <td>{{ $property->id }}</td>
                            <td>
                                <strong>{{ $property->reference }}</strong>
                                @if($property->id_gesimo)
                                    <div class="small text-muted" title="ID GESIMO">GES: {{ $property->id_gesimo }}</div>
                                @endif
                                <div class="small text-muted" style="font-size: 0.72rem;">{{ $property->phase->project->label }}</div>
                            </td>
                            <td>{{ $property->building ?: '—' }}</td>
                            <td>{{ $property->apartment_number ?: '—' }}</td>
                            <td>
                                @if($property->floor !== null)
                                    <span class="badge bg-light text-dark border">{{ $property->floor === 0 ? 'RDC' : 'Étage ' . $property->floor }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-primary border fw-semibold">
                                    {{ $property->architectural_type ?: $property->propertyType->name }}
                                </span>
                            </td>
                            <td><strong>{{ number_format($property->surface_habitable ?: $property->surface, 2) }}</strong> m²</td>
                            <td>
                                @if($property->surface_terrasse)
                                    <span>{{ number_format($property->surface_terrasse, 2) }} m²</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($property->surface_cadastrale)
                                    <span>{{ number_format($property->surface_cadastrale, 2) }} m²</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    @if($property->has_2d)
                                        <span class="badge bg-secondary" title="Plan 2D disponible">2D</span>
                                    @endif
                                    @if($property->has_3d)
                                        <span class="badge bg-primary" title="Plan 3D disponible">3D</span>
                                    @endif
                                    @if($property->t360)
                                        <span class="badge bg-dark" title="Visite 360">360°</span>
                                    @endif
                                    @if(!$property->has_2d && !$property->has_3d && !$property->t360)
                                        <span class="text-muted small">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ number_format($property->price, 2, ',', ' ') }} DH</td>
                            <td>
                                @if($property->propertyStatus)
<span
    class="badge property-status-badge"
    data-status-color="{{ $property->propertyStatus->color }}"
>
    {{ $property->propertyStatus->name }}
</span>
                                @else
                                    <span class="badge bg-secondary">—</span>
                                @endif

                                @if($property->latestMaquetteStatusSync)
                                    @php($sync = $property->latestMaquetteStatusSync)
                                    <div class="small mt-1" title="{{ $sync->failure_message }}">
                                        Maquette:
                                        <span class="badge {{ $sync->status === 'synchronized' ? 'bg-success' : ($sync->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                            {{ $sync->status }}
                                        </span>
                                        @if($sync->last_attempt_at)
                                            <span class="text-muted">{{ $sync->last_attempt_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>
                                @elseif($property->maquette_reference)
                                    <div class="small text-muted mt-1">Maquette: en attente de synchronisation</div>
                                @endif

                                @can('update', $property)
                                    <form action="{{ route('properties.status.update', $property) }}" method="POST" class="mt-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="visually-hidden" for="property-status-{{ $property->id }}">
                                            Nouveau statut pour {{ $property->reference }}
                                        </label>
                                        <div class="d-flex gap-1">
                                            <select id="property-status-{{ $property->id }}" name="property_status_id" class="form-select form-select-sm" aria-label="Nouveau statut">
                                                @foreach($propertyStatuses as $status)
                                                    <option value="{{ $status->id }}" @selected((int) $property->property_status_id === (int) $status->id)>
                                                        {{ $status->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Enregistrer le statut">
                                                Enregistrer
                                            </button>
                                        </div>
                                    </form>
                                @endcan
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">

                                    <a href="{{ route('properties.show', $property) }}"
                                       class="btn btn-info btn-sm">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @can('properties.edit')
                                    <a href="{{ route('properties.edit', $property) }}"
                                       class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @endcan

                                    @can('properties.delete')
                                    <form action="{{ route('properties.destroy', $property) }}"
                                          method="POST"
                                          class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            onclick="return confirm('Supprimer ce bien ?')"
                                            class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                    @endcan

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="text-center py-5">
                                Aucun bien immobilier trouvé.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $properties->links() }}

    </div>

</div>

<div class="modal fade" id="importPropertiesModal" tabindex="-1" aria-labelledby="importPropertiesModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('properties.import.preview') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="importPropertiesModalLabel">Importer des biens</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                  <div class="mb-3">
                      <label for="properties-import-mode" class="form-label">Mode</label>
                      <select name="mode" id="properties-import-mode" class="form-select" required>
                          <option value="create" @selected(session('import_mode', old('mode', 'create')) === 'create')>Créer de nouveaux biens</option>
                          <option value="update" @selected(session('import_mode', old('mode')) === 'update')>Mettre à jour les biens correspondants</option>
                      </select>
                      <div class="form-text">Le mode mise à jour identifie un bien par référence et tranche. Le statut et la publication restent inchangés.</div>
                  </div>
                <p class="small text-muted">
                    Formats acceptés : XLSX, XLS et CSV. Le modèle standard reste disponible ci-dessous.
                    Les fichiers d’appartements avec les colonnes ID, IMMEBLE, APP, ETAGE, TYPE, SUR_APP, SUR_TER, SUR_CAD, T360, ID GESIMO, D2 et D3 sont aussi reconnus avec leurs variantes.<br>
                    <a href="{{ route('properties.import.template') }}">Télécharger le modèle CSV</a>
                    · <a href="{{ route('properties.import.template', ['format' => 'xlsx']) }}">Télécharger le modèle Excel (.xlsx)</a>
                </p>
                <div class="mb-3">
                    <label for="properties-import-phase" class="form-label">Tranche (requise pour le format appartements)</label>
                    <select name="phase_id" id="properties-import-phase" class="form-select">
                        <option value="">Sélectionner une tranche</option>
                        @foreach($phases as $phase)
                            <option value="{{ $phase->id }}" @selected((string) session('import_phase_id', old('phase_id')) === (string) $phase->id)>{{ $phase->project?->label }} — {{ $phase->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Le format appartements ne contient pas le projet ni la tranche. Son prix est initialisé à 0.</div>
                </div>
                <div class="mb-3">
                    <label for="properties-import-file" class="form-label">Fichier</label>
                    <input type="file" name="file" id="properties-import-file" class="form-control" accept=".csv,.xlsx,.xls" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Importer</button>
            </div>
        </form>
    </div>
</div>

@if(session('import_errors'))
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-warning text-dark">
            <strong class="me-auto">Erreurs d'import</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fermer"></button>
        </div>
        <div class="toast-body">
            <ul class="mb-0">
                @foreach(session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endif

@if(session('pending_attribute_summary'))
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1090">
    <div class="toast show" role="status" aria-live="polite">
        <div class="toast-header"><strong class="me-auto">Colonnes en attente de validation</strong></div>
        <div class="toast-body">
            @foreach(session('pending_attribute_summary') as $pending)
                <div class="mb-2"><strong>{{ $pending['column_name'] }}</strong> · {{ $pending['row_count'] }} ligne(s)<br>
                    <small>Exemples : {{ implode(', ', $pending['sample_values']) ?: 'aucune valeur' }}</small></div>
            @endforeach
            <p>Le fichier n'a pas ete importe. Approuvez les definitions puis reimportez-le en mode {{ session('import_mode', 'create') === 'update' ? 'mise a jour' : 'creation' }}.</p>
            @if(auth()->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']))<a href="{{ route('property-attributes.index') }}">Examiner et traiter la file de revue dans le Dashboard</a>@endif
        </div>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(session('show_import_modal'))
    const importModal = document.getElementById('importPropertiesModal');
    if (importModal && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(importModal).show();
    }
    @endif

    // Apply dynamic property status colors
    document.querySelectorAll('.property-status-badge').forEach(function (badge) {
        const color = badge.dataset.statusColor;

        if (color && CSS.supports('color', color)) {
            badge.style.backgroundColor = color;
        }
    });
    const projectFilter = document.getElementById('projectFilter');
    const phaseFilter = document.getElementById('phaseFilter');

    if (!projectFilter || !phaseFilter) return;

    const allPhases = Array.from(phaseFilter.options).slice(1);

    function filterPhases() {
        const projectId = projectFilter.value;
        const currentPhaseId = phaseFilter.value;

        phaseFilter.innerHTML = '<option value="">Toutes les tranches</option>';

        allPhases.forEach(function (option) {
            if (!projectId || option.dataset.project === projectId) {
                phaseFilter.appendChild(option.cloneNode(true));
            }
        });

        const stillAvailable = Array.from(phaseFilter.options).some(function (option) {
            return option.value === currentPhaseId;
        });

        if (stillAvailable) {
            phaseFilter.value = currentPhaseId;
        }
    }

    projectFilter.addEventListener('change', filterPhases);
    filterPhases();
});
</script>

@endsection
