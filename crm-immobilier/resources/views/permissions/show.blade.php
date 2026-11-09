@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Détails de la permission')
@section('content')

<style>

    .permission-show-page{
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

    .permission-show-page .btn-back{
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

    .permission-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .permission-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .permission-show-page .card-body{
        padding:28px;
    }

    .permission-show-page h6.text-muted{
        font-size:.78rem;
        font-weight:600;
        color:var(--text-muted) !important;
        text-transform:uppercase;
        letter-spacing:.03em;
        margin-bottom:6px;
    }

    .permission-show-page p.fs-5{
        color:var(--text);
        font-size:1.05rem !important;
    }

    .permission-show-page hr{
        border-color:var(--line);
        opacity:1;
    }

    .permission-show-page .badge.bg-primary{
        background:var(--emerald) !important;
        color:#fff !important;
        font-weight:600;
        font-size:.78rem;
        padding:6px 12px;
        border-radius:999px;
    }

</style>

<div class="container-fluid permission-show-page">

    <div class="mb-3">
        <a href="{{ route('permissions.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <div class="row mb-4">

                <div class="col-md-4">

                    <h6 class="text-muted">
                        ID
                    </h6>

                    <p class="fs-5">
                        {{ $permission->id }}
                    </p>

                </div>

                <div class="col-md-8">

                    <h6 class="text-muted">
                        Nom de la permission
                    </h6>

                    <p class="fs-5">
                        <i class="bi bi-key" style="color:var(--gold);"></i>
                        <strong>
                            {{ $permission->name }}
                        </strong>
                    </p>

                </div>

            </div>

            <hr>

            <div class="row">

                <div class="col-md-6">

                    <h6 class="text-muted">
                        Guard
                    </h6>

                    <span class="badge bg-primary">
                        {{ $permission->guard_name }}
                    </span>

                </div>

                <div class="col-md-6">

                    <h6 class="text-muted">
                        Date de création
                    </h6>

                    <p>
                        <i class="bi bi-calendar" style="color:var(--text-muted);"></i>
                        {{ $permission->created_at->format('d/m/Y H:i') }}
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection