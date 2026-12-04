@extends('layouts.admin-pro')

@section('page-eyebrow', 'Administration · Intégrations')
@section('page-title', 'Assistant de Migration des Biens Maquette')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.maquette-api-connections.index') }}" class="text-decoration-none small text-muted">
                <i class="ri-arrow-left-line me-1"></i> Retour aux connexions
            </a>
            <h1 class="h4 mt-2 mb-1">Migration des Biens Legacy Maquette</h1>
            <p class="text-muted mb-0">Rattachement explicite des appartements existants vers les connexions API de leur projet.</p>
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

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fs-6 fw-bold mb-0">Biens possédant une référence Maquette sans connexion attribuée</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Réf. Interne</th>
                        <th>Réf. Maquette</th>
                        <th>Projet / Tranche</th>
                        <th>Type & Statut</th>
                        <th>Connexion Cible du Projet</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unlinkedProperties as $prop)
                        @php
                            $project = $prop->phase?->project;
                            $availableConnections = $project ? $project->apiConnections()->active()->get() : collect();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('properties.show', $prop) }}" class="fw-semibold text-decoration-none">
                                    {{ $prop->reference }}
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $prop->maquette_reference }}</span>
                            </td>
                            <td>
                                @if($project)
                                    <div>{{ $project->label }}</div>
                                    <div class="text-muted small">{{ $prop->phase?->name ?? 'Sans tranche' }}</div>
                                @else
                                    <span class="text-danger small">Projet orphelin</span>
                                @endif
                            </td>
                            <td>
                                <div class="small">{{ $prop->propertyType?->name ?? '-' }}</div>
                                <span class="badge bg-light text-secondary border small">{{ $prop->propertyStatus?->name ?? '-' }}</span>
                            </td>
                            <td style="min-width: 250px;">
                                @if($availableConnections->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.maquette-api-connections.migrate-property', $prop) }}" id="migrate-form-{{ $prop->id }}" class="d-flex gap-2">
                                        @csrf
                                        <select name="connection_id" class="form-select form-select-sm" required>
                                            @foreach($availableConnections as $ac)
                                                <option value="{{ $ac->id }}">
                                                    {{ $ac->name }} ({{ $ac->publication_status }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    <span class="badge bg-warning text-dark">Aucune connexion active sur ce projet</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($availableConnections->isNotEmpty())
                                    <button type="submit" form="migrate-form-{{ $prop->id }}" class="btn btn-sm btn-primary">
                                        <i class="ri-link me-1"></i> Associer
                                    </button>
                                @else
                                    @if($project)
                                        <a href="{{ route('admin.maquette-api-connections.create') }}?project_id={{ $project->id }}" class="btn btn-sm btn-outline-secondary">
                                            Créer connexion
                                        </a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="ri-checkbox-circle-line ri-2x text-success mb-2 d-block"></i>
                                Parfait ! Tous les biens avec référence Maquette sont déjà associés à une connexion API explicite.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($unlinkedProperties->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $unlinkedProperties->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
