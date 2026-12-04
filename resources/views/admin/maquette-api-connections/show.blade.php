@extends('layouts.admin-pro')

@section('page-eyebrow', 'Administration · Intégrations')
@section('page-title', 'Détails de la Connexion Maquette')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.maquette-api-connections.index') }}" class="text-decoration-none small text-muted">
                <i class="ri-arrow-left-line me-1"></i> Retour à la liste
            </a>
            <h1 class="h4 mt-2 mb-1">{{ $connection->name }}</h1>
            <p class="text-muted mb-0">ID Public : <code>{{ $connection->public_id }}</code> · Créée le {{ $connection->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($connection->properties_count > 0)
                <button class="btn btn-warning text-dark fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#modalReimportWarning">
                    <i class="ri-refresh-line me-1"></i> Réimporter les biens ({{ $connection->properties_count }} existants)
                </button>
            @else
                <form method="POST" action="{{ route('admin.maquette-api-connections.import-apartments', $connection) }}" class="d-inline">
                    @csrf
                    <select name="phase_id" class="form-select form-select-sm d-inline-block w-auto" required aria-label="Phase cible">
                        <option value="">Choisir une phase</option>
                        @foreach($phases as $phase)<option value="{{ $phase->id }}">{{ $phase->name }}</option>@endforeach
                    </select>
                    <button class="btn btn-success" type="submit">
                        <i class="ri-download-cloud-2-line me-1"></i> Importer les biens depuis la Maquette
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('admin.maquette-api-connections.test', $connection) }}" class="d-inline">
                @csrf
                <button class="btn btn-outline-secondary" type="submit">
                    <i class="ri-rfid-line me-1"></i> Tester la connexion
                </button>
            </form>

            @if($connection->isDraft() || $connection->isPaused())
                <form method="POST" action="{{ route('admin.maquette-api-connections.publish', $connection) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-success" type="submit">
                        <i class="ri-check-line me-1"></i> Publier
                    </button>
                </form>
            @endif

            @if($connection->isPublished())
                <form method="POST" action="{{ route('admin.maquette-api-connections.pause', $connection) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-warning" type="submit">
                        <i class="ri-pause-line me-1"></i> Suspendre
                    </button>
                </form>
            @endif

            @if(!$connection->isArchived())
                <a href="{{ route('admin.maquette-api-connections.edit', $connection) }}" class="btn btn-primary">
                    <i class="ri-pencil-line me-1"></i> Modifier
                </a>
            @endif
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

    <div class="row g-4">
        {{-- Left column: Details & Status --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-bold">Informations de la Passerelle</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">Statut Publication</dt>
                        <dd class="col-sm-8">
                            @if($connection->isPublished())
                                <span class="badge bg-success">Publié (Actif)</span>
                                @if($connection->published_at)
                                    <span class="small text-muted ms-1">le {{ $connection->published_at->format('d/m/Y H:i') }}</span>
                                @endif
                            @elseif($connection->isPaused())
                                <span class="badge bg-warning text-dark">Suspendu</span>
                            @elseif($connection->isArchived())
                                <span class="badge bg-secondary">Archivé</span>
                            @else
                                <span class="badge bg-light text-secondary border">Brouillon</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">État de Santé</dt>
                        <dd class="col-sm-8">
                            @if($connection->health_status === 'healthy')
                                <span class="badge bg-success"><i class="ri-check-line me-1"></i> Sain (Healthy)</span>
                            @elseif($connection->health_status === 'failed')
                                <span class="badge bg-danger"><i class="ri-close-line me-1"></i> Échec</span>
                            @else
                                <span class="badge bg-light text-secondary border">Inconnu</span>
                            @endif
                            @if($connection->last_tested_at)
                                <div class="small text-muted mt-1">Dernier test : {{ $connection->last_tested_at->format('d/m/Y H:i:s') }} ({{ $connection->last_tested_at->diffForHumans() }})</div>
                            @endif
                            @if($connection->last_error_message)
                                <div class="small text-danger mt-1">Erreur : {{ $connection->last_error_message }} (code: {{ $connection->last_error_code }})</div>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Base URL</dt>
                        <dd class="col-sm-8"><code>{{ $connection->base_url }}</code></dd>

                        <dt class="col-sm-4 text-muted">Status URL</dt>
                        <dd class="col-sm-8">
                            @if($connection->status_url)
                                <code>{{ $connection->status_url }}</code>
                            @else
                                <span class="text-muted small">Standard ({base_url}/admin/api_status.php)</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Réf. Projet Externe</dt>
                        <dd class="col-sm-8">
                            @if($connection->external_project_reference)
                                <span class="badge bg-info text-dark font-monospace">{{ $connection->external_project_reference }}</span>
                            @else
                                <span class="text-muted small">Identique au projet CRM ({{ $connection->project?->reference }})</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Réf. Exemple (Test)</dt>
                        <dd class="col-sm-8">
                            @if($connection->sample_apartment_reference)
                                <code>{{ $connection->sample_apartment_reference }}</code>
                            @else
                                <span class="text-muted small">Non renseigné</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Identifiants / Token</dt>
                        <dd class="col-sm-8">
                            @if(!empty($connection->credentials['token']))
                                <span class="badge bg-light text-success border"><i class="ri-shield-keyhole-line me-1"></i> Token configuré & chiffré</span>
                            @else
                                <span class="text-muted small">Aucun identifiant requis</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>

            {{-- Project and Commercial details --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-bold">Projet & Équipe Commerciale</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">Projet Propriétaire</dt>
                        <dd class="col-sm-8">
                            @if($connection->project)
                                <a href="{{ route('projects.show', $connection->project) }}" class="fw-semibold text-decoration-none">
                                    {{ $connection->project->label }}
                                </a>
                                <div class="text-muted small">{{ $connection->project->reference }} · {{ $connection->project->city }}</div>
                            @else
                                <span class="text-danger">Projet introuvable</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Commerciaux Assignés</dt>
                        <dd class="col-sm-8">
                            @if($connection->project && $connection->project->agents->isNotEmpty())
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($connection->project->agents as $agent)
                                        <span class="badge bg-light text-dark border">{{ $agent->name }} ({{ $agent->email }})</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted small">Aucun commercial assigné à ce projet</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Biens Liés</dt>
                        <dd class="col-sm-8">
                            <a href="{{ route('properties.index', ['project_id' => $connection->project_id]) }}" class="badge bg-primary text-decoration-none">
                                {{ $connection->properties_count }} bien(s) associé(s)
                            </a>
                        </dd>

                        <dt class="col-sm-4 text-muted">Total Synchronisations</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-light text-secondary border">{{ $connection->status_syncs_count }} événement(s)</span>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Right column: Recent Synchronization Logs --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Historique Récent des Synchronisations</span>
                    <span class="badge bg-light text-secondary border">{{ $recentSyncs->count() }} derniers</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bien</th>
                                <th>Statut Maquette</th>
                                <th>Résultat</th>
                                <th>HTTP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSyncs as $sync)
                                <tr>
                                    <td class="small text-muted">{{ $sync->created_at->format('d/m H:i') }}</td>
                                    <td>
                                        @if($sync->property)
                                            <a href="{{ route('properties.show', $sync->property) }}" class="small fw-semibold text-decoration-none">
                                                {{ $sync->property->reference }}
                                            </a>
                                        @else
                                            <span class="small text-muted">#{{ $sync->property_id }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $sync->etat_cible ?? '-' }}</span>
                                    </td>
                                    <td>
                                        @if($sync->status === 'synchronized')
                                            <span class="badge bg-success">Succès</span>
                                        @elseif($sync->status === 'unmapped')
                                            <span class="badge bg-secondary">Non mappé</span>
                                        @else
                                            <span class="badge bg-danger" title="{{ $sync->failure_message }}">{{ $sync->outcome ?? 'Échec' }}</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $sync->http_status ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Aucun historique de synchronisation pour le moment.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL AVERTISSEMENT RÉIMPORTATION ORANGE --}}
<div class="modal fade" id="modalReimportWarning" tabindex="-1" aria-labelledby="modalReimportWarningLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark border-0">
                <h5 class="modal-title fw-bold" id="modalReimportWarningLabel">
                    <i class="ri-alert-line me-2 fs-5"></i>Attention : Biens déjà importés
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 mb-3 rounded" style="background-color: #FFFBEB; border-left: 4px solid #F59E0B;">
                    <div class="d-flex gap-2">
                        <i class="ri-information-fill text-warning fs-4"></i>
                        <div>
                            <strong class="text-dark">Cette connexion possède déjà {{ $connection->properties_count }} bien(s) enregistré(s) dans le CRM.</strong>
                            <p class="text-muted small mb-0 mt-1">
                                Une nouvelle importation synchronisera les informations depuis la maquette. Les biens existants seront mis à jour avec les dernières données (surfaces, états, plans) et les nouveaux lots éventuels seront ajoutés.
                            </p>
                        </div>
                    </div>
                </div>
                <p class="mb-0 small text-secondary">
                    Souhaitez-vous confirmer la réimportation et la synchronisation complète de tous les lots ?
                </p>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <form method="POST" action="{{ route('admin.maquette-api-connections.import-apartments', $connection) }}">
                    @csrf
                    <select name="phase_id" class="form-select mb-2" required aria-label="Phase cible">
                        <option value="">Choisir une phase</option>
                        @foreach($phases as $phase)<option value="{{ $phase->id }}">{{ $phase->name }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-warning text-dark fw-bold">
                        <i class="ri-refresh-line me-1"></i> Confirmer la réimportation
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
