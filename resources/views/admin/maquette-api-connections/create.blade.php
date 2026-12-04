@extends('layouts.admin-pro')

@section('page-eyebrow', 'Administration · Intégrations')
@section('page-title', 'Nouvelle Connexion Maquette API')

@section('content')
<div class="container-fluid" style="max-width: 900px;">
    {{-- Header --}}
    <div class="mb-4">
        <a href="{{ route('admin.maquette-api-connections.index') }}" class="text-decoration-none small text-muted">
            <i class="ri-arrow-left-line me-1"></i> Retour à la liste des connexions
        </a>
        <h1 class="h4 mt-2 mb-1">Créer une connexion Maquette API</h1>
        <p class="text-muted mb-0">Assistant de configuration centralisée par commercial et projet associé.</p>
    </div>

    {{-- Error messages --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h6 class="alert-heading fw-bold mb-1"><i class="ri-error-warning-line me-1"></i> Erreur de validation</h6>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    {{-- Creation Form --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.maquette-api-connections.store') }}" id="create-connection-form">
                @csrf

                {{-- Étape 1 : Sélection du Projet --}}
                <div class="mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary rounded-circle px-2 py-1">1</span>
                        <h5 class="mb-0 fs-6 fw-bold">Sélection du Projet</h5>
                    </div>
                    <p class="text-muted small mb-3">Choisissez le projet propriétaire de la connexion API (avec ou sans commercial assigné).</p>

                    <div class="row">
                        <div class="col-md-8">
                            <label for="project_id" class="form-label fw-semibold">Projet propriétaire <span class="text-danger">*</span></label>
                            <select name="project_id" id="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                                <option value="">-- Sélectionner un projet --</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>
                                        {{ $project->label }} ({{ $project->reference }})@if($project->city) · {{ $project->city }}@endif
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text" id="project_help">Le projet est le propriétaire effectif de la passerelle API.</div>
                            @error('project_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Étape 2 : Commerciaux assignés (optionnel) --}}
                <div class="mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary rounded-circle px-2 py-1">2</span>
                        <h5 class="mb-0 fs-6 fw-bold">Commerciaux assignés <span class="text-muted fw-normal small">(optionnel)</span></h5>
                    </div>
                    <p class="text-muted small mb-3">Sélectionnez zéro, un ou plusieurs commerciaux à associer à ce projet.</p>

                    <input type="hidden" name="sync_commercials" value="1">
                    @php
                        $oldCommercialIds = old('commercial_ids');
                    @endphp
                    <div class="row g-2" id="commercials-container">
                        @forelse($commercials as $commercial)
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input
                                        class="form-check-input commercial-checkbox @error('commercial_ids') is-invalid @enderror"
                                        type="checkbox"
                                        name="commercial_ids[]"
                                        value="{{ $commercial->id }}"
                                        id="commercial_{{ $commercial->id }}"
                                        @checked(is_array($oldCommercialIds) && in_array((string) $commercial->id, array_map('strval', $oldCommercialIds), true))
                                    >
                                    <label class="form-check-label" for="commercial_{{ $commercial->id }}">
                                        {{ $commercial->name }} <span class="text-muted small">({{ $commercial->email }})</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <span class="text-muted small">Aucun commercial disponible.</span>
                            </div>
                        @endforelse
                    </div>
                    @error('commercial_ids')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    @error('commercial_ids.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Étape 3 : Paramètres de Connexion API --}}
                <div class="mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary rounded-circle px-2 py-1">3</span>
                        <h5 class="mb-0 fs-6 fw-bold">Paramètres de Connexion Maquette</h5>
                    </div>
                    <p class="text-muted small mb-3">Détails d'accès au serveur externe Maquette.</p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Nom de la connexion <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Ex: Maquette Officielle V1" required maxlength="255">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="provider" class="form-label fw-semibold">Provider</label>
                            <select name="provider" id="provider" class="form-select">
                                <option value="maquette" selected>Maquette</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="endpoint_mode" class="form-label fw-semibold">Mode d'API</label>
                            <select name="endpoint_mode" id="endpoint_mode" class="form-select">
                                <option value="v1" selected>v1 (Standard)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="base_url" class="form-label fw-semibold">Base URL Maquette <span class="text-danger">*</span></label>
                            <input type="url" name="base_url" id="base_url" class="form-control @error('base_url') is-invalid @enderror" value="{{ old('base_url') }}" placeholder="https://maquette.domaine.com/api" required maxlength="255">
                            <div class="form-text">Point d'entrée principal pour la lecture des lots.</div>
                            @error('base_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="status_url" class="form-label fw-semibold">Status URL (optionnel)</label>
                            <input type="text" name="status_url" id="status_url" class="form-control @error('status_url') is-invalid @enderror" value="{{ old('status_url') }}" placeholder="https://maquette.domaine.com/admin/api_status.php" maxlength="255">
                            <div class="form-text">URL absolue ou chemin relatif pour la mise à jour des états.</div>
                            @error('status_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="external_project_reference" class="form-label fw-semibold">Réf. Projet Externe (Maquette)</label>
                            <input type="text" name="external_project_reference" id="external_project_reference" class="form-control @error('external_project_reference') is-invalid @enderror" value="{{ old('external_project_reference') }}" placeholder="Ex: PRJ-EXT-001" maxlength="100">
                            <div class="form-text">À renseigner si la référence projet dans Maquette diffère du CRM.</div>
                            @error('external_project_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="sample_apartment_reference" class="form-label fw-semibold">Réf. Appartement Exemple (Test)</label>
                            <input type="text" name="sample_apartment_reference" id="sample_apartment_reference" class="form-control @error('sample_apartment_reference') is-invalid @enderror" value="{{ old('sample_apartment_reference') }}" placeholder="Ex: APT-101" maxlength="100">
                            <div class="form-text">Utilisé lors des tests de diagnostic pour valider la lecture d'un lot.</div>
                            @error('sample_apartment_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="token" class="form-label fw-semibold">API Token / Clé d'authentification</label>
                            <input type="password" name="token" id="token" class="form-control @error('token') is-invalid @enderror" placeholder="Bearer Token secret (optionnel)" maxlength="500" autocomplete="new-password">
                            <div class="form-text text-muted">
                                <i class="ri-shield-check-line text-success me-1"></i> Stocké de manière chiffrée. Ne sera jamais réaffiché en clair.
                            </div>
                            @error('token')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Étape 4 & 5 : Actions et Enregistrement --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2">
                    <a href="{{ route('admin.maquette-api-connections.index') }}" class="btn btn-outline-secondary">
                        Annuler
                    </a>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="ri-save-line me-1"></i> Enregistrer en mode Brouillon
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Dynamic Project -> Assigned Commercials Pre-selection Script --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const projectSelect = document.getElementById('project_id');
    const checkboxes = document.querySelectorAll('.commercial-checkbox');
    const hasOldCommercials = {{ is_array(old('commercial_ids')) ? 'true' : 'false' }};

    const projectAgents = {
        @foreach($projects as $p)
            "{{ $p->id }}": @json($p->agents->pluck('id')->map(fn($id) => (string) $id)->values()),
        @endforeach
    };

    function syncCheckboxesForProject() {
        const selectedProjectId = projectSelect.value;
        const assignedIds = projectAgents[selectedProjectId] || [];

        checkboxes.forEach(function (checkbox) {
            checkbox.checked = assignedIds.includes(String(checkbox.value));
        });
    }

    projectSelect.addEventListener('change', syncCheckboxesForProject);

    if (projectSelect.value && !hasOldCommercials) {
        syncCheckboxesForProject();
    }
});
</script>
@endsection
