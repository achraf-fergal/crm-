@extends('layouts.admin-pro')
@section('page-eyebrow', 'Immobilier')
@section('page-title', 'Détails de la tranche')
@section('content')

<style>

    .phase-show-page{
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

    .phase-show-page .btn-back{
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

    .phase-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .phase-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .phase-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .phase-show-page label.fw-bold{
        color:var(--text-muted) !important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600 !important;
    }

    .phase-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .phase-show-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .phase-show-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .phase-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
        letter-spacing:.01em;
    }

    .phase-show-page .card-footer{
        background:var(--card) !important;
        border-top:1px solid var(--line);
        padding:16px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .phase-show-page .card-footer .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald) !important;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .phase-show-page .card-footer .btn-warning:hover{
        background:var(--gold-light);
        color:var(--emerald) !important;
    }

    .phase-show-page .card-footer .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .phase-show-page .card-footer .btn-danger:hover{
        background:#8C3F2C;
        color:#fff;
    }

</style>

<div class="container-fluid phase-show-page">

    <div class="mb-3">
        <a href="{{ route('phases.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Projet
                    </label>

                    <div class="form-control">

                        {{ $phase->project->label }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Référence
                    </label>

                    <div class="form-control">

                        {{ $phase->reference }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Nom de la tranche
                    </label>

                    <div class="form-control">

                        {{ $phase->name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold text-secondary">
                        Statut
                    </label>

                    <div class="form-control">

                        @if($phase->status)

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

                <div class="col-md-12 mb-4">

                    <label class="fw-bold text-secondary">
                        Description
                    </label>

                    <div class="form-control"
                         style="min-height:120px; align-items:flex-start; padding-top:12px;">

                        {{ $phase->description ?: 'Aucune description.' }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold text-secondary">
                        Créé le
                    </label>

                    <div class="form-control">

                        {{ $phase->created_at->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold text-secondary">
                        Dernière modification
                    </label>

                    <div class="form-control">

                        {{ $phase->updated_at->format('d/m/Y H:i') }}

                    </div>

                </div>

            </div>

        </div>

        <div class="card-footer">

            @can('phases.edit')

            <a href="{{ route('phases.edit',$phase) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil-square"></i>

                Modifier

            </a>

            @endcan

            @can('phases.delete')

            <form action="{{ route('phases.destroy',$phase) }}"
                  method="POST">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Supprimer cette tranche ?')">

                    <i class="bi bi-trash"></i>

                    Supprimer

                </button>

            </form>

            @endcan

        </div>

    </div>

</div>

@endsection