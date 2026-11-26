@extends('layouts.admin-pro')
@section('page-eyebrow', 'Immobilier')
@section('page-title', 'Projets immobiliers')
@section('content')

<style>

    .project-page{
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

    .project-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .project-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .project-page .btn-add-new{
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

    .project-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .project-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .project-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .project-page .form-control,
    .project-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .project-page .form-control:focus,
    .project-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .project-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
    }

    .project-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .project-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .project-page table{
        margin:0;
    }

    .project-page thead{
        background:var(--porcelain);
    }

    .project-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .project-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .project-page tbody tr:hover{
        background:var(--porcelain);
    }

    .project-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .project-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .project-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .project-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .project-page .btn-info{
        background:#E4EEE6;
        color:var(--emerald) !important;
    }

    .project-page .btn-info:hover{
        background:var(--emerald);
        color:#fff !important;
    }

    .project-page .btn-warning{
        background:#FBF1D9;
        color:#8A6A14 !important;
    }

    .project-page .btn-warning:hover{
        background:var(--gold);
        color:var(--emerald) !important;
    }

    .project-page .btn-danger{
        background:#F6E4DD;
        color:var(--clay);
    }

    .project-page .btn-danger:hover{
        background:var(--clay);
        color:#fff;
    }

    .project-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .project-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid project-page">

    <div class="toolbar">

        @can('projects.create')

        <a href="{{ ! auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']) ? route('commercial.projects.create') : route('projects.create') }}"
           class="btn-add-new">

            <i class="bi bi-plus-circle"></i>
            Nouveau projet

        </a>

        @endcan

    </div>

    <div class="filters-card">

        <form method="GET"
              action="{{ route('projects.index') }}"
              class="row g-3 align-items-end">

            <div class="col-md-4">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Référence, projet ou ville..."
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-3">
                <label>Ville</label>
                <select name="city" class="form-select">
                    <option value="">Toutes les villes</option>
                    @foreach($cities as $cityOption)
                        <option value="{{ $cityOption }}" {{ $city === $cityOption ? 'selected' : '' }}>
                            {{ $cityOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    <option value="1" {{ (string) $status === '1' ? 'selected' : '' }}>Actif</option>
                    <option value="0" {{ (string) $status === '0' ? 'selected' : '' }}>Inactif</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('projects.index') }}" class="btn-filter flex-fill text-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>

        </form>

    </div>

    <div class="table-card">

        <div class="table-responsive">

            <table class="table">

                <thead>

                <tr>
                    <th>#</th>
                    <th>Référence</th>
                    <th>Projet</th>
                    <th>Ville</th>
                    <th>Date ouverture</th>
                    <th>Statut</th>
                    <th class="text-center" width="150">Actions</th>
                </tr>

                </thead>

                <tbody>

                @forelse($projects as $project)

                    <tr>

                        <td>{{ $project->id }}</td>

                        <td>
                            <strong>{{ $project->reference }}</strong>
                        </td>

                        <td>{{ $project->label }}</td>

                        <td>{{ $project->city }}</td>

                        <td>{{ $project->opening_date->format('d/m/Y') }}</td>

                        <td>

                            @if($project->status)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-danger">Inactif</span>
                            @endif

                        </td>

                        <td class="text-center">

                            <div class="d-inline-flex gap-1">

                                @can('projects.view')

                                <a href="{{ route('projects.show',$project) }}"
                                   class="btn btn-info btn-sm"
                                   title="Voir">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @endcan

                                @can('projects.edit')

                                <a href="{{ route('projects.edit',$project) }}"
                                   class="btn btn-warning btn-sm"
                                   title="Modifier">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                @endcan

                                @can('viewAny', [App\Models\ProjectApiConnection::class, $project])
                                <a href="{{ route('commercial.projects.maquette-connections.index', $project) }}"
                                   class="btn btn-sm btn-outline-success"
                                   title="Configurer Maquette API" aria-label="Configurer Maquette API">
                                    <i class="bi bi-diagram-3"></i>
                                </a>
                                @endcan

                                <a href="{{ route('properties.index', ['project_id' => $project->id]) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Gérer les appartements" aria-label="Gérer les appartements">
                                    <i class="bi bi-houses"></i>
                                </a>

                                @can('projects.delete')

                                <form action="{{ route('projects.destroy',$project) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
                                        title="Supprimer"
                                        onclick="return confirm('Supprimer ce projet ?')">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </form>

                                @endcan

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7" class="text-center py-5">

                            <i class="bi bi-building fs-2 d-block mb-2"></i>
                            Aucun projet trouvé.

                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </div>

    @if($projects->hasPages())

    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

        <div class="text-muted small">

            Affichage de
            <strong>{{ $projects->firstItem() }}</strong>
            à
            <strong>{{ $projects->lastItem() }}</strong>
            sur
            <strong>{{ $projects->total() }}</strong>
            projets

        </div>

        <div>

            {{ $projects->links() }}

        </div>

    </div>

    @endif

</div>

@endsection
