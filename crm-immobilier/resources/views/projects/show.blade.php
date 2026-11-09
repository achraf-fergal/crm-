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

@endsection