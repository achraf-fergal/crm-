@extends('layouts.admin-pro')
@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Détails du projet')
@section('content')

<style>

    .project-show-page{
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

    .project-show-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        text-decoration:none;
        padding:6px 2px;
        border-bottom:1px solid transparent;
    }

    .project-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .project-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .project-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .project-show-page label.fw-bold{
        color:var(--text-muted) !important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600 !important;
    }

    .project-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .project-show-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .project-show-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .project-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
        letter-spacing:.01em;
    }

    .project-show-page .card-footer{
        background:var(--card) !important;
        border-top:1px solid var(--line);
        padding:16px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .project-show-page .card-footer .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald) !important;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .project-show-page .card-footer .btn-warning:hover{
        background:var(--gold-light);
        color:var(--emerald) !important;
    }

    .project-show-page .card-footer .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .project-show-page .card-footer .btn-danger:hover{
        background:#8C3F2C;
        color:#fff;
    }

    .project-show-page .gallery-img{
        height:160px;
        width:100%;
        object-fit:cover;
        border-radius:10px;
        cursor:zoom-in;
        transition:transform .2s ease, box-shadow .2s ease;
    }

    .project-show-page .gallery-img:hover{
        transform:scale(1.03);
        box-shadow:0 6px 18px rgba(0,0,0,.18);
    }

</style>

<div class="container-fluid project-show-page">

    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
        @can('viewAny', [App\Models\ProjectApiConnection::class, $project])
            <a class="btn btn-outline-success" href="{{ route('commercial.projects.maquette-connections.index', $project) }}">
                <i class="bi bi-diagram-3 me-1"></i> Gérer Maquette API
            </a>
        @endcan
        <a class="btn btn-outline-primary" href="{{ route('properties.index', ['project_id' => $project->id]) }}">
            <i class="bi bi-houses me-1"></i> Gérer les appartements
        </a>
    </div>

    <div class="mb-3">
        <a href="{{ route('projects.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    @if($project->images->isNotEmpty())

        <div class="card mb-3">

            <div class="card-body">

                <div class="row g-2">

                    @foreach($project->images as $image)

                        <div class="col-md-3">

                            <div class="position-relative">

                                <img src="{{ $image->url }}"
                                     class="gallery-img"
                                     alt="{{ $image->original_name }}">

                                @if($image->is_cover)

                                    <span class="badge bg-warning position-absolute top-0 end-0 m-2">
                                        Couverture
                                    </span>

                                @endif

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>

        </div>

    @else

        <div class="alert alert-light border mb-3">

            Aucune photo disponible pour ce projet.

        </div>

    @endif

    <div class="card">

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Référence
                    </label>

                    <div class="form-control">

                        {{ $project->reference }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Nom du projet
                    </label>

                    <div class="form-control">

                        {{ $project->label }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Date d'ouverture
                    </label>

                    <div class="form-control">

                        {{ $project->opening_date->format('d/m/Y') }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Ville
                    </label>

                    <div class="form-control">

                        {{ $project->city }}

                    </div>

                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold text-secondary">
                        Adresse
                    </label>

                    <div class="form-control">

                        {{ $project->address }}

                    </div>

                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold text-secondary">
                        Description
                    </label>

                    <div class="form-control"
                         style="min-height:120px; align-items:flex-start; padding-top:12px;">

                        {{ $project->description ?: 'Aucune description.' }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold text-secondary">
                        Statut
                    </label>

                    <div class="form-control">

                        @if($project->status)

                            <span class="badge bg-success">

                                Actif

                            </span>

                        @else

                            <span class="badge bg-danger">

                                Inactif

                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold text-secondary">
                        Créé le
                    </label>

                    <div class="form-control">

                        {{ $project->created_at->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-md-4 mb-3">
                    <label class="fw-bold text-secondary">Publication portail</label>
                    <div class="form-control">{{ $project->is_published ? 'Publié' : 'Non publié' }}</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="fw-bold text-secondary">Date de publication</label>
                    <div class="form-control">{{ $project->published_at?->format('d/m/Y H:i') ?? 'Non programmée' }}</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="fw-bold text-secondary">Mise en avant</label>
                    <div class="form-control">{{ $project->is_featured ? 'Oui' : 'Non' }}</div>
                </div>

                <div class="col-md-12 mt-4">

                    <label class="fw-bold text-secondary">
                        Agents responsables
                    </label>

                    <div class="form-control" style="min-height:44px; align-items:flex-start; padding-top:10px; gap:8px; flex-wrap:wrap;">

                        @forelse($project->agents as $agent)
                            <span class="badge bg-secondary">
                                <i class="bi bi-person-fill"></i>
                                {{ $agent->name }}
                            </span>
                        @empty
                            <span class="text-muted">Aucun agent affecté à ce projet.</span>
                        @endforelse

                    </div>

                </div>

            </div>

        </div>

        <div class="card-footer">

            @can('projects.edit')

            <a href="{{ route('projects.edit',$project) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil-square"></i>

                Modifier

            </a>

            @endcan

            @can('projects.delete')

            <form action="{{ route('projects.destroy',$project) }}"
                  method="POST">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Supprimer ce projet ?')">

                    <i class="bi bi-trash"></i>

                    Supprimer

                </button>

            </form>

            @endcan

        </div>

        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Phases et appartements</h5>
            <div class="d-flex gap-2">
                @can('create', \App\Models\Phase::class)
                    <a class="btn btn-sm btn-outline-success" href="{{ route('phases.create', ['project_id' => $project->id]) }}">Ajouter une phase</a>
                @endcan
                <a class="btn btn-sm btn-outline-primary" href="{{ route('properties.index', ['project_id' => $project->id]) }}">Gérer les appartements</a>
            </div>
        </div>
        <div class="card-body">
            @forelse($project->phases as $phase)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div><strong>{{ $phase->reference }} · {{ $phase->name }}</strong>
                            <span class="badge {{ $phase->status ? 'bg-success' : 'bg-secondary' }} ms-2">{{ $phase->status ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('properties.index', ['project_id' => $project->id, 'phase_id' => $phase->id]) }}">Appartements</a>
                            @can('update', $phase)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('phases.edit', $phase) }}">Modifier la phase</a>
                            @endcan
                            @can('create', \App\Models\Property::class)
                                <a class="btn btn-sm btn-outline-success" href="{{ route('properties.create', ['phase_id' => $phase->id]) }}">Ajouter un appartement</a>
                            @endcan
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Référence</th><th>Appartement</th><th>Statut</th><th>Prix</th><th></th></tr></thead>
                            <tbody>
                            @forelse($phase->properties as $property)
                                <tr>
                                    <td>{{ $property->reference }}</td><td>{{ $property->title }}</td>
                                    <td>{{ $property->propertyStatus?->name ?? '—' }}</td><td>{{ number_format((float) $property->price, 2, ',', ' ') }}</td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('properties.show', $property) }}">Détails</a>
                                        @can('update', $property)<a class="btn btn-sm btn-outline-secondary" href="{{ route('properties.edit', $property) }}">Modifier</a>@endcan</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">Aucun appartement dans cette phase.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">Aucune phase pour ce projet.</p>
            @endforelse
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Documents du projet</h5>
            @can('create', \App\Models\Document::class)
                <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.create', ['documentable_type' => \App\Models\Project::class, 'documentable_id' => $project->id]) }}">Ajouter un document</a>
            @endcan
        </div>
        <div class="card-body">
            @forelse($project->documents as $document)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div><strong>{{ $document->title }}</strong><div class="small text-muted">{{ $document->original_name }} · {{ $document->category?->name }}</div></div>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.download', $document) }}">Télécharger</a>
                        @can('update', $document)<a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.edit', $document) }}">Modifier</a>@endcan
                        @can('delete', $document)<form method="POST" action="{{ route('documents.destroy', $document) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button></form>@endcan
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">Aucun document pour ce projet.</p>
            @endforelse
        </div>
    </div>

    {{-- SECTION: MAQUETTE API CONNECTIONS --}}
    @can('viewAny', [\App\Models\ProjectApiConnection::class, $project])
    <div class="card mt-4" id="maquette-connections-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-diagram-3-fill fs-5 text-success"></i>
                <h5 class="mb-0 fw-bold">Maquette API Connections</h5>
                <span class="badge bg-secondary rounded-pill">{{ $project->apiConnections->count() }}</span>
            </div>

            @can('create', [\App\Models\ProjectApiConnection::class, $project])
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalAddConnection">
                <i class="bi bi-plus-circle me-1"></i> Ajouter une connexion
            </button>
            @endcan
        </div>

        <div class="card-body p-0">
            @if(session('success'))
                <div class="alert alert-success m-3 mb-0 alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger m-3 mb-0 alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning m-3 mb-0 alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Connexion</th>
                            <th>Provider / Mode</th>
                            <th>Base URL</th>
                            <th>Publication</th>
                            <th>Santé</th>
                            <th>Biens liés</th>
                            <th>Dernier test / Succès</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($project->apiConnections as $conn)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">{{ $conn->name }}</div>
                                    <small class="text-muted font-monospace" title="Public ID : {{ $conn->public_id }}">
                                        {{ Str::limit($conn->public_id, 13) }}
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ strtoupper($conn->provider) }}</span>
                                    <span class="badge bg-light text-secondary border">{{ $conn->endpoint_mode }}</span>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 200px;" title="{{ $conn->masked_base_url }}">
                                        {{ $conn->masked_base_url }}
                                    </div>
                                    @if($conn->status_url)
                                        <small class="text-muted d-block text-truncate" style="max-width: 200px;" title="Status: {{ $conn->status_url }}">
                                            Status: {{ $conn->status_url }}
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    @if($conn->publication_status === 'published')
                                        <span class="badge bg-success">Publiée</span>
                                    @elseif($conn->publication_status === 'paused')
                                        <span class="badge bg-warning text-dark">Suspendue</span>
                                    @elseif($conn->publication_status === 'archived')
                                        <span class="badge bg-dark">Archivée</span>
                                    @else
                                        <span class="badge bg-secondary">Brouillon</span>
                                    @endif
                                </td>
                                <td>
                                    @if($conn->health_status === 'healthy')
                                        <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> En ligne</span>
                                    @elseif(in_array($conn->health_status, ['error', 'failed'], true))
                                        <span class="text-danger fw-semibold" title="{{ $conn->last_error_message }}">
                                            <i class="bi bi-x-circle-fill"></i> Erreur
                                        </span>
                                    @else
                                        <span class="text-muted"><i class="bi bi-question-circle"></i> Inconnu</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark">{{ $conn->properties_count }} bien(s)</span>
                                </td>
                                <td>
                                    <small class="d-block text-muted">
                                        Test : {{ $conn->last_tested_at ? $conn->last_tested_at->format('d/m/Y H:i') : 'Jamais' }}
                                    </small>
                                    <small class="d-block text-success">
                                        Succès : {{ $conn->last_success_at ? $conn->last_success_at->format('d/m/Y H:i') : '—' }}
                                    </small>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-1 flex-wrap">
                                        {{-- Tester --}}
                                        @can('test', $conn)
                                        <form action="{{ route('projects.api-connections.test', [$project, $conn]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Tester la connexion">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                        </form>
                                        @endcan

                                        {{-- Publier --}}
                                        @can('publish', $conn)
                                        @if($conn->publication_status !== 'published' && $conn->publication_status !== 'archived')
                                        <form action="{{ route('projects.api-connections.publish', [$project, $conn]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Publier">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan

                                        {{-- Suspendre --}}
                                        @can('pause', $conn)
                                        @if($conn->publication_status === 'published')
                                        <form action="{{ route('projects.api-connections.pause', [$project, $conn]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Suspendre">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan

                                        {{-- Modifier --}}
                                        @can('update', $conn)
                                        @if($conn->publication_status !== 'archived')
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-conn"
                                                data-id="{{ $conn->id }}"
                                                data-name="{{ $conn->name }}"
                                                data-provider="{{ $conn->provider }}"
                                                data-base-url="{{ $conn->base_url }}"
                                                data-status-url="{{ $conn->status_url }}"
                                                data-endpoint-mode="{{ $conn->endpoint_mode }}"
                                                data-update-url="{{ route('projects.api-connections.update', [$project, $conn]) }}"
                                                title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        @endif
                                        @endcan

                                        {{-- Archiver --}}
                                        @can('archive', $conn)
                                        @if($conn->publication_status !== 'archived')
                                        <form action="{{ route('projects.api-connections.archive', [$project, $conn]) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Archiver cette connexion API ? Les nouvelles synchronisations ne pourront plus l\'utiliser.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-dark" title="Archiver">
                                                <i class="bi bi-archive"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan

                                        {{-- Supprimer --}}
                                        @can('archive', $conn)
                                        @if($conn->properties_count === 0 && $conn->status_syncs_count === 0)
                                        <form action="{{ route('projects.api-connections.destroy', [$project, $conn]) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Supprimer définitivement cette connexion ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan
                                    </div>

                                    @if($conn->last_error_message)
                                        <div class="mt-1 small text-danger text-start">
                                            <i class="bi bi-info-circle"></i> {{ Str::limit($conn->last_error_message, 60) }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle me-1"></i> Aucune connexion Maquette API configurée pour ce projet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endcan

    {{-- MODAL AJOUT CONNEXION --}}
    @can('create', [\App\Models\ProjectApiConnection::class, $project])
    <div class="modal fade" id="modalAddConnection" tabindex="-1" aria-labelledby="modalAddConnectionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('projects.api-connections.store', $project) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalAddConnectionLabel">Nouvelle connexion Maquette API</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nom de la connexion <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="Ex : Maquette Tranche 1">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Base URL <span class="text-danger">*</span></label>
                            <input type="url" name="base_url" class="form-control" required placeholder="https://maquette.domain.com/interactive">
                            <div class="form-text">URL de base de la maquette (HTTPS obligatoire en production).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Status URL (optionnel)</label>
                            <input type="url" name="status_url" class="form-control" placeholder="https://maquette.domain.com/admin/api_status.php">
                            <div class="form-text">Laissez vide si identique à la Base URL.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Token d'authentification</label>
                            <input type="password" name="token" class="form-control" placeholder="Clé secrète / Bearer Token" autocomplete="new-password">
                            <div class="form-text">Ce token est stocké de manière chiffrée.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Provider</label>
                                <select name="provider" class="form-select">
                                    <option value="maquette" selected>Maquette</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Endpoint Mode</label>
                                <select name="endpoint_mode" class="form-select">
                                    <option value="v1" selected>v1</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Enregistrer la connexion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan

    {{-- MODAL MODIFICATION CONNEXION --}}
    @can('viewAny', [\App\Models\ProjectApiConnection::class, $project])
    <div class="modal fade" id="modalEditConnection" tabindex="-1" aria-labelledby="modalEditConnectionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formEditConnection" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalEditConnectionLabel">Modifier la connexion API</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nom de la connexion <span class="text-danger">*</span></label>
                            <input type="text" id="edit_name" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Base URL <span class="text-danger">*</span></label>
                            <input type="url" id="edit_base_url" name="base_url" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Status URL (optionnel)</label>
                            <input type="url" id="edit_status_url" name="status_url" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nouveau Token d'authentification</label>
                            <input type="password" id="edit_token" name="token" class="form-control" placeholder="Laissez vide pour conserver le token actuel" autocomplete="new-password">
                            <div class="form-text">Laissez vide si vous ne souhaitez pas modifier le token existant.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Provider</label>
                                <select id="edit_provider" name="provider" class="form-select">
                                    <option value="maquette">Maquette</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Endpoint Mode</label>
                                <select id="edit_endpoint_mode" name="endpoint_mode" class="form-select">
                                    <option value="v1">v1</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editButtons = document.querySelectorAll('.btn-edit-conn');
            const editModalEl = document.getElementById('modalEditConnection');
            const editForm = document.getElementById('formEditConnection');
            const editName = document.getElementById('edit_name');
            const editBaseUrl = document.getElementById('edit_base_url');
            const editStatusUrl = document.getElementById('edit_status_url');
            const editProvider = document.getElementById('edit_provider');
            const editEndpointMode = document.getElementById('edit_endpoint_mode');
            const editToken = document.getElementById('edit_token');

            if (editButtons.length && editModalEl) {
                const modalInstance = new bootstrap.Modal(editModalEl);
                editButtons.forEach(btn => {
                    btn.addEventListener('click', function () {
                        editForm.action = this.dataset.updateUrl;
                        editName.value = this.dataset.name || '';
                        editBaseUrl.value = this.dataset.baseUrl || '';
                        editStatusUrl.value = this.dataset.statusUrl || '';
                        editProvider.value = this.dataset.provider || 'maquette';
                        editEndpointMode.value = this.dataset.endpointMode || 'v1';
                        editToken.value = '';
                        modalInstance.show();
                    });
                });
            }
        });
    </script>
    @endcan

    </div>

</div>

@endsection
