@extends('layouts.admin-pro')

@section('page-eyebrow', 'Administration · Intégrations')
@section('page-title', 'Connexions Maquette API')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Connexions Maquette API (Centralisées)</h1>
            <p class="text-muted mb-0">Gestion globale des passerelles Maquette pour tous les commerciaux et tous les projets.</p>
        </div>
        <div class="d-flex gap-2">
            @if($unlinkedPropertiesCount > 0)
                <a href="{{ route('admin.maquette-api-connections.migration') }}" class="btn btn-outline-warning">
                    <i class="ri-git-merge-line me-1"></i> Migration legacy ({{ $unlinkedPropertiesCount }})
                </a>
            @endif
            <a href="{{ route('admin.maquette-api-connections.create') }}" class="btn btn-primary">
                <i class="ri-add-line me-1"></i> Nouvelle connexion API
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $class)
        @if(session($key))
            <div class="alert alert-{{ $class }} alert-dismissible fade show mb-4" role="alert">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif
    @endforeach

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Total connexions</div>
                        <div class="h4 mb-0 mt-1">{{ $totalConnections }}</div>
                    </div>
                    <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary">
                        <i class="ri-links-line ri-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Connexions publiées</div>
                        <div class="h4 mb-0 mt-1 text-success">{{ $publishedConnections }}</div>
                    </div>
                    <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success">
                        <i class="ri-checkbox-circle-line ri-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Santé opérationnelle</div>
                        <div class="h4 mb-0 mt-1 text-info">{{ $healthyConnections }}</div>
                    </div>
                    <div class="rounded-circle p-2 bg-info bg-opacity-10 text-info">
                        <i class="ri-heart-pulse-line ri-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">En anomalie / échec</div>
                        <div class="h4 mb-0 mt-1 text-danger">{{ $failedConnections }}</div>
                    </div>
                    <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger">
                        <i class="ri-alert-line ri-xl"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.maquette-api-connections.index') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Rechercher nom, URL, projet..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="commercial_id" class="form-select form-select-sm">
                        <option value="">Tous les commerciaux</option>
                        @foreach($commercials as $c)
                            <option value="{{ $c->id }}" @selected((string)request('commercial_id') === (string)$c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="project_id" class="form-select form-select-sm">
                        <option value="">Tous les projets</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string)request('project_id') === (string)$p->id)>{{ $p->label }} ({{ $p->reference }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="publication_status" class="form-select form-select-sm">
                        <option value="">Statut de publication</option>
                        <option value="draft" @selected(request('publication_status') === 'draft')>Brouillon</option>
                        <option value="published" @selected(request('publication_status') === 'published')>Publié</option>
                        <option value="paused" @selected(request('publication_status') === 'paused')>Suspendu</option>
                        <option value="archived" @selected(request('publication_status') === 'archived')>Archivé</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="health_status" class="form-select form-select-sm">
                        <option value="">État de santé</option>
                        <option value="healthy" @selected(request('health_status') === 'healthy')>Sain (Healthy)</option>
                        <option value="failed" @selected(request('health_status') === 'failed')>Échec (Failed)</option>
                        <option value="unknown" @selected(request('health_status') === 'unknown')>Inconnu</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100" title="Filtrer">
                        <i class="ri-filter-line"></i>
                    </button>
                    @if(request()->hasAny(['search', 'commercial_id', 'project_id', 'publication_status', 'health_status']))
                        <a href="{{ route('admin.maquette-api-connections.index') }}" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">
                            <i class="ri-close-line"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Connections Table --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nom & Provider</th>
                        <th>Projet propriétaire</th>
                        <th>Commerciaux assignés</th>
                        <th>URL / Réf. Externe</th>
                        <th>Publication</th>
                        <th>Santé</th>
                        <th class="text-center">Biens</th>
                        <th class="text-center">Syncs</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($connections as $conn)
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <a href="{{ route('admin.maquette-api-connections.show', $conn) }}" class="text-decoration-none text-dark">
                                        {{ $conn->name }}
                                    </a>
                                </div>
                                <div class="text-muted small">
                                    <span class="badge bg-light text-secondary">{{ $conn->provider }} / {{ $conn->endpoint_mode }}</span>
                                    @if(!empty($conn->credentials))
                                        <i class="ri-key-2-line text-warning ms-1" title="Identifiants configurés"></i>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($conn->project)
                                    <a href="{{ route('projects.show', $conn->project) }}" class="fw-semibold text-decoration-none">
                                        {{ $conn->project->label }}
                                    </a>
                                    <div class="text-muted small">{{ $conn->project->reference }} · {{ $conn->project->city }}</div>
                                @else
                                    <span class="text-danger">Projet orphelin</span>
                                @endif
                            </td>
                            <td>
                                @if($conn->project && $conn->project->agents->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($conn->project->agents as $agent)
                                            <span class="badge bg-light text-dark border">{{ $agent->name }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small">Aucun commercial assigné</span>
                                @endif
                            </td>
                            <td>
                                <div class="small font-monospace text-truncate" style="max-width: 220px;" title="{{ $conn->base_url }}">
                                    {{ $conn->base_url }}
                                </div>
                                @if($conn->external_project_reference)
                                    <div class="text-muted small">Réf. ext : <code>{{ $conn->external_project_reference }}</code></div>
                                @endif
                            </td>
                            <td>
                                @if($conn->isPublished())
                                    <span class="badge bg-success">Publié</span>
                                @elseif($conn->isPaused())
                                    <span class="badge bg-warning text-dark">Suspendu</span>
                                @elseif($conn->isArchived())
                                    <span class="badge bg-secondary">Archivé</span>
                                @else
                                    <span class="badge bg-light text-secondary border">Brouillon</span>
                                @endif
                            </td>
                            <td>
                                @if($conn->health_status === 'healthy')
                                    <span class="badge bg-success" title="Dernier succès : {{ $conn->last_success_at?->diffForHumans() }}">Sain</span>
                                @elseif($conn->health_status === 'failed')
                                    <span class="badge bg-danger" title="{{ $conn->last_error_message ?: $conn->last_error_code }}">Échec</span>
                                @else
                                    <span class="badge bg-light text-secondary border">Inconnu</span>
                                @endif
                                @if($conn->last_tested_at)
                                    <div class="text-muted small" style="font-size: 0.72rem;">{{ $conn->last_tested_at->diffForHumans() }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('properties.index', ['project_id' => $conn->project_id]) }}" class="badge bg-light text-dark border text-decoration-none">
                                    {{ $conn->properties_count }}
                                </a>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-secondary">{{ $conn->status_syncs_count }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    {{-- Test button --}}
                                    <form method="POST" action="{{ route('admin.maquette-api-connections.test', $conn) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-outline-secondary" type="submit" title="Tester la connexion">
                                            <i class="ri-rfid-line"></i>
                                        </button>
                                    </form>

                                    {{-- Lifecycle controls --}}
                                    @if($conn->isDraft() || $conn->isPaused())
                                        <form method="POST" action="{{ route('admin.maquette-api-connections.publish', $conn) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-outline-success" type="submit" title="Publier">
                                                <i class="ri-check-line"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if($conn->isPublished())
                                        <form method="POST" action="{{ route('admin.maquette-api-connections.pause', $conn) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-outline-warning" type="submit" title="Suspendre">
                                                <i class="ri-pause-line"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if(!$conn->isArchived())
                                        <form method="POST" action="{{ route('admin.maquette-api-connections.archive', $conn) }}" class="d-inline" onsubmit="return confirm('Archiver cette connexion ?');">
                                            @csrf
                                            <button class="btn btn-outline-secondary" type="submit" title="Archiver">
                                                <i class="ri-archive-line"></i>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Edit --}}
                                    @if(!$conn->isArchived())
                                        <a href="{{ route('admin.maquette-api-connections.edit', $conn) }}" class="btn btn-outline-primary" title="Modifier">
                                            <i class="ri-pencil-line"></i>
                                        </a>
                                    @endif

                                    {{-- Details --}}
                                    <a href="{{ route('admin.maquette-api-connections.show', $conn) }}" class="btn btn-outline-info" title="Détails & Logs">
                                        <i class="ri-eye-line"></i>
                                    </a>

                                    {{-- Delete if unused --}}
                                    @if($conn->properties_count === 0 && $conn->status_syncs_count === 0)
                                        <form method="POST" action="{{ route('admin.maquette-api-connections.destroy', $conn) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette connexion ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger" type="submit" title="Supprimer">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="ri-inbox-line ri-2x mb-2 d-block"></i>
                                Aucune connexion Maquette API trouvée avec ces critères.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($connections->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $connections->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
