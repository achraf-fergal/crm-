@extends('layouts.admin-pro')

@section('page-eyebrow', 'Mes Projets · Maquette API')
@section('page-title', 'Connexions Maquette')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('projects.show', $project) }}" class="text-decoration-none small">← Retour au projet</a>
            <h2 class="h4 mt-2 mb-1">{{ $project->label }}</h2>
            <p class="text-muted mb-0">{{ $project->reference }} · {{ $project->city }}</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="{{ route('properties.index', ['project_id' => $project->id]) }}">Gérer les appartements</a>
            @can('update', $project)
                <a class="btn btn-outline-secondary" href="{{ route('projects.edit', $project) }}">Modifier le projet</a>
            @endcan
        </div>
    </div>

    @foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $class)
        @if(session($key))<div class="alert alert-{{ $class }}" role="status">{{ session($key) }}</div>@endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @can('create', [\App\Models\ProjectApiConnection::class, $project])
    <details class="card border-0 shadow-sm mb-4" id="add-maquette-connection" open>
        <summary class="card-header bg-white fw-semibold py-3" style="cursor:pointer">+ Ajouter une connexion Maquette</summary>
        <div class="card-body">
            <form method="POST" action="{{ route('commercial.projects.maquette-connections.store', $project) }}" class="row g-3">
                @csrf
                <div class="col-md-6"><label class="form-label">Nom de la connexion *</label><input class="form-control" name="name" required maxlength="255" value="{{ old('name') }}" placeholder="Maquette principale"></div>
                <div class="col-md-3"><label class="form-label">Provider / type API</label><select class="form-select" name="provider"><option value="maquette">Maquette</option></select></div>
                <div class="col-md-3"><label class="form-label">Mode API</label><select class="form-select" name="endpoint_mode"><option value="v1">v1</option></select></div>
                <div class="col-md-6"><label class="form-label">Base URL *</label><input class="form-control" type="url" name="base_url" required maxlength="255" value="{{ old('base_url') }}" placeholder="https://example.com/maquette"></div>
                <div class="col-md-6"><label class="form-label">Status URL</label><input class="form-control" type="url" name="status_url" maxlength="255" value="{{ old('status_url') }}" placeholder="https://example.com/status"></div>
                <div class="col-md-8"><label class="form-label">API Token / credentials</label><input class="form-control" type="password" name="token" maxlength="500" autocomplete="new-password" placeholder="Token secret (facultatif)"><div class="form-text">Les identifiants sont chiffrés au stockage et ne sont jamais réaffichés.</div></div>
                <div class="col-md-4 d-flex align-items-end"><button class="btn btn-success w-100" type="submit">Ajouter la connexion</button></div>
            </form>
        </div>
    </details>
    @endcan

    <div class="d-flex align-items-center gap-2 mb-3"><h3 class="h5 mb-0">Connexions du projet</h3><span class="badge bg-secondary">{{ $connections->count() }}</span></div>
    @forelse($connections as $connection)
        <article class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <div><strong>{{ $connection->name }}</strong><span class="badge bg-light text-dark border ms-2">{{ strtoupper($connection->provider) }} · {{ $connection->endpoint_mode }}</span></div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="small text-muted">Santé:</span>
                    @if($connection->health_status === 'healthy')<span class="badge bg-success">En ligne</span>
                    @elseif(in_array($connection->health_status, ['error', 'failed'], true))<span class="badge bg-danger">Erreur</span>
                    @else<span class="badge bg-secondary">Inconnue</span>@endif
                    <span class="small text-muted ms-2">Publication:</span>
                    @php($publicationLabels = ['draft' => 'Brouillon', 'published' => 'Publiée', 'paused' => 'Suspendue', 'archived' => 'Archivée'])
                    <span class="badge {{ $connection->publication_status === 'published' ? 'bg-primary' : ($connection->publication_status === 'archived' ? 'bg-dark' : 'bg-warning text-dark') }}">{{ $publicationLabels[$connection->publication_status] ?? $connection->publication_status }}</span>
                </div>
            </div>
            <div class="card-body">
                @if($connection->isArchived())
                    <div class="alert alert-secondary py-2">Cette connexion est archivée et verrouillée. Ajoutez une nouvelle connexion Maquette pour utiliser une configuration différente.</div>
                @endif
                <div class="row small mb-3">
                    <div class="col-lg-6"><span class="text-muted">Base URL :</span> <code>{{ $connection->masked_base_url }}</code></div>
                    <div class="col-lg-6"><span class="text-muted">Status URL :</span> <code>{{ $connection->status_url ?: '—' }}</code></div>
                    <div class="col-lg-6 mt-2"><span class="text-muted">Identifiants :</span> {{ empty($connection->credentials) ? 'Non configurés' : 'Configurés · valeur masquée' }}</div>
                    <div class="col-lg-6 mt-2"><span class="text-muted">Dernier test :</span> {{ $connection->last_tested_at?->format('d/m/Y H:i') ?? 'Jamais' }} · {{ $connection->properties_count }} appartement(s) lié(s)</div>
                </div>
                @if($connection->last_error_message)<div class="alert alert-warning py-2">{{ $connection->last_error_message }}</div>@endif

                @can('update', $connection)
                    @if(!$connection->isArchived())
                    <details class="border rounded p-3 mb-3">
                        <summary class="fw-semibold" style="cursor:pointer">Modifier cette connexion</summary>
                        <form method="POST" action="{{ route('commercial.projects.maquette-connections.update', [$project, $connection]) }}" class="row g-3 mt-1">
                            @csrf @method('PUT')
                            <div class="col-md-6"><label class="form-label">Nom *</label><input class="form-control" name="name" required maxlength="255" value="{{ $connection->name }}"></div>
                            <div class="col-md-3"><label class="form-label">Provider / type API</label><select class="form-select" name="provider"><option value="maquette" @selected($connection->provider === 'maquette')>Maquette</option></select></div>
                            <div class="col-md-3"><label class="form-label">Mode API</label><select class="form-select" name="endpoint_mode"><option value="v1" @selected($connection->endpoint_mode === 'v1')>v1</option></select></div>
                            <div class="col-md-6"><label class="form-label">Base URL *</label><input class="form-control" type="url" name="base_url" required maxlength="255" value="{{ $connection->base_url }}"></div>
                            <div class="col-md-6"><label class="form-label">Status URL</label><input class="form-control" type="url" name="status_url" maxlength="255" value="{{ $connection->status_url }}"></div>
                            <div class="col-md-8"><label class="form-label">Remplacer le token</label><input class="form-control" type="password" name="token" maxlength="500" autocomplete="new-password" placeholder="Laisser vide pour conserver le token actuel"></div>
                            <div class="col-md-4 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                    @endif
                @endcan

                <div class="d-flex flex-wrap gap-2">
                    @can('update', $connection)
                        @if($connection->properties_count > 0)
                            <button class="btn btn-sm btn-warning text-dark fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#modalReimportComm{{ $connection->id }}">
                                <i class="ri-refresh-line me-1"></i>Réimporter les biens ({{ $connection->properties_count }})
                            </button>
                        @else
                            <form method="POST" action="{{ route('commercial.projects.maquette-connections.import-apartments', [$project, $connection]) }}">
                                @csrf
                                <select name="phase_id" class="form-select form-select-sm mb-2" required aria-label="Phase cible">
                                    <option value="">Choisir une phase</option>
                                    @foreach($project->phases as $phase)<option value="{{ $phase->id }}">{{ $phase->name }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-success">
                                    <i class="ri-download-cloud-2-line me-1"></i>Importer les biens depuis la Maquette
                                </button>
                            </form>
                        @endif
                    @endcan
                    @can('test', $connection)<form method="POST" action="{{ route('commercial.projects.maquette-connections.test', [$project, $connection]) }}">@csrf<button class="btn btn-sm btn-outline-primary">Tester la connexion</button></form>@endcan
                    @can('publish', $connection)
                        @if(!$connection->isArchived() && !$connection->isPublished())<form method="POST" action="{{ route('commercial.projects.maquette-connections.publish', [$project, $connection]) }}">@csrf<button class="btn btn-sm btn-outline-success">Publier</button></form>@endif
                    @endcan
                    @can('pause', $connection)
                        @if($connection->isPublished())<form method="POST" action="{{ route('commercial.projects.maquette-connections.pause', [$project, $connection]) }}">@csrf<button class="btn btn-sm btn-outline-warning">Mettre en pause</button></form>@endif
                    @endcan
                    @can('archive', $connection)
                        @if(!$connection->isArchived())<form method="POST" action="{{ route('commercial.projects.maquette-connections.archive', [$project, $connection]) }}" onsubmit="return confirm('Archiver cette connexion ?')">@csrf<button class="btn btn-sm btn-outline-dark">Archiver</button></form>@endif
                        @if($connection->properties_count === 0 && $connection->status_syncs_count === 0)<form method="POST" action="{{ route('commercial.projects.maquette-connections.destroy', [$project, $connection]) }}" onsubmit="return confirm('Supprimer cette connexion ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Supprimer</button></form>@endif
                    @endcan
                </div>

                {{-- MODAL AVERTISSEMENT ORANGE COMMERCIAL --}}
                @if($connection->properties_count > 0)
                <div class="modal fade" id="modalReimportComm{{ $connection->id }}" tabindex="-1" aria-labelledby="modalReimportCommLabel{{ $connection->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header bg-warning text-dark border-0">
                                <h5 class="modal-title fw-bold" id="modalReimportCommLabel{{ $connection->id }}">
                                    <i class="ri-alert-line me-2 fs-5"></i>Attention : Biens déjà importés
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="p-3 mb-3 rounded" style="background-color: #FFFBEB; border-left: 4px solid #F59E0B;">
                                    <div class="d-flex gap-2">
                                        <i class="ri-information-fill text-warning fs-4"></i>
                                        <div>
                                            <strong class="text-dark">Cette connexion possède déjà {{ $connection->properties_count }} bien(s) enregistré(s) pour ce projet.</strong>
                                            <p class="text-muted small mb-0 mt-1">
                                                Une nouvelle importation synchronisera les informations depuis la maquette. Les biens existants seront mis à jour avec les dernières données et les nouveaux lots éventuels seront ajoutés.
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
                                <form method="POST" action="{{ route('commercial.projects.maquette-connections.import-apartments', [$project, $connection]) }}">
                                    @csrf
                                    <select name="phase_id" class="form-select mb-2" required aria-label="Phase cible">
                                        <option value="">Choisir une phase</option>
                                        @foreach($project->phases as $phase)<option value="{{ $phase->id }}">{{ $phase->name }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="btn btn-warning text-dark fw-bold">
                                        <i class="ri-refresh-line me-1"></i> Confirmer la réimportation
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </article>
    @empty
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Aucune connexion API n’est configurée. Le projet reste utilisable sans connexion Maquette.</div></div>
    @endforelse
</div>
@endsection
