@extends('layouts.admin-pro')

@section('page-eyebrow', 'Administration · Intégrations')
@section('page-title', 'Modifier la Connexion Maquette API')

@section('content')
<div class="container-fluid" style="max-width: 900px;">
    {{-- Header --}}
    <div class="mb-4">
        <a href="{{ route('admin.maquette-api-connections.index') }}" class="text-decoration-none small text-muted">
            <i class="ri-arrow-left-line me-1"></i> Retour à la liste des connexions
        </a>
        <h1 class="h4 mt-2 mb-1">Modifier la connexion « {{ $connection->name }} »</h1>
        <p class="text-muted mb-0">Mise à jour des paramètres de la passerelle Maquette API.</p>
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

    {{-- Edit Form --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.maquette-api-connections.update', $connection) }}">
                @csrf
                @method('PUT')

                @php
                    $hasDependencies = $connection->properties()->exists() || $connection->statusSyncs()->exists();
                @endphp

                {{-- Propriétaire et Projet --}}
                <div class="mb-4 pb-3 border-bottom">
                    <h5 class="fs-6 fw-bold mb-3">1. Projet Associé</h5>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="project_id" class="form-label fw-semibold">Projet propriétaire <span class="text-danger">*</span></label>
                            @if($hasDependencies)
                                <input type="hidden" name="project_id" value="{{ $connection->project_id }}">
                                <input type="text" class="form-control bg-light" value="{{ $connection->project?->label }} ({{ $connection->project?->reference }})" readonly>
                                <div class="form-text text-warning">
                                    <i class="ri-lock-line me-1"></i> Le projet ne peut plus être réassigné car cette connexion possède déjà des biens liés ou un historique de synchronisation.
                                </div>
                            @else
                                <select name="project_id" id="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                                    @foreach($projects as $p)
                                        <option value="{{ $p->id }}" @selected(old('project_id', $connection->project_id) == $p->id)>
                                            {{ $p->label }} ({{ $p->reference }}) · {{ $p->city }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">Ce projet n'ayant aucun bien ni historique lié, il peut encore être modifié.</div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Paramètres de Connexion --}}
                <div class="mb-4 pb-3 border-bottom">
                    <h5 class="fs-6 fw-bold mb-3">2. Paramètres Maquette API</h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Nom de la connexion <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $connection->name) }}" required maxlength="255">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="provider" class="form-label fw-semibold">Provider</label>
                            <select name="provider" id="provider" class="form-select">
                                <option value="maquette" @selected(old('provider', $connection->provider) === 'maquette')>Maquette</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="endpoint_mode" class="form-label fw-semibold">Mode d'API</label>
                            <select name="endpoint_mode" id="endpoint_mode" class="form-select">
                                <option value="v1" @selected(old('endpoint_mode', $connection->endpoint_mode) === 'v1')>v1 (Standard)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="base_url" class="form-label fw-semibold">Base URL Maquette <span class="text-danger">*</span></label>
                            <input type="url" name="base_url" id="base_url" class="form-control @error('base_url') is-invalid @enderror" value="{{ old('base_url', $connection->base_url) }}" required maxlength="255">
                            <div class="form-text">Point d'entrée principal pour la lecture des lots.</div>
                            @error('base_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="status_url" class="form-label fw-semibold">Status URL (optionnel)</label>
                            <input type="text" name="status_url" id="status_url" class="form-control @error('status_url') is-invalid @enderror" value="{{ old('status_url', $connection->status_url) }}" maxlength="255">
                            <div class="form-text">URL absolue ou chemin relatif pour la mise à jour des états.</div>
                            @error('status_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="external_project_reference" class="form-label fw-semibold">Réf. Projet Externe (Maquette)</label>
                            <input type="text" name="external_project_reference" id="external_project_reference" class="form-control @error('external_project_reference') is-invalid @enderror" value="{{ old('external_project_reference', $connection->external_project_reference) }}" maxlength="100">
                            <div class="form-text">À renseigner si la référence projet dans Maquette diffère du CRM.</div>
                            @error('external_project_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="sample_apartment_reference" class="form-label fw-semibold">Réf. Appartement Exemple (Test)</label>
                            <input type="text" name="sample_apartment_reference" id="sample_apartment_reference" class="form-control @error('sample_apartment_reference') is-invalid @enderror" value="{{ old('sample_apartment_reference', $connection->sample_apartment_reference) }}" maxlength="100">
                            <div class="form-text">Utilisé lors des tests de diagnostic pour valider la lecture d'un lot.</div>
                            @error('sample_apartment_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="token" class="form-label fw-semibold">API Token / Clé d'authentification</label>
                            <input type="password" name="token" id="token" class="form-control @error('token') is-invalid @enderror" placeholder="{{ !empty($connection->credentials['token']) ? '•••••••••••••••• (Inchangé - laissez vide pour conserver)' : 'Nouveau token secret' }}" maxlength="500" autocomplete="new-password">
                            <div class="form-text text-muted">
                                @if(!empty($connection->credentials['token']))
                                    <span class="text-success"><i class="ri-checkbox-circle-line me-1"></i> Un token est actuellement configuré et chiffré. Laissez ce champ vide pour le conserver.</span>
                                @else
                                    <span>Aucun token configuré actuellement.</span>
                                @endif
                            </div>
                            @error('token')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2">
                    <a href="{{ route('admin.maquette-api-connections.index') }}" class="btn btn-outline-secondary">
                        Annuler
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line me-1"></i> Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
