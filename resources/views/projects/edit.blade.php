@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Modifier projet')

@section('content')

<style>

    .project-form-page{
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

    .project-form-page .btn-back{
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

    .project-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .project-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .project-form-page .card-body{
        padding:28px;
    }

    .project-form-page .alert-danger{
        border-radius:10px;
        border:1px solid #E6C3B8;
        background:#F6E4DD;
        color:var(--clay);
    }

    .project-form-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    .project-form-page .form-control,
    .project-form-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .project-form-page .form-control:focus,
    .project-form-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .project-form-page textarea.form-control{
        resize:vertical;
    }

    .project-form-page .is-invalid{
        border-color:var(--clay) !important;
    }

    .project-form-page .invalid-feedback{
        color:var(--clay);
        font-size:.8rem;
    }

    .project-form-page hr{
        border-color:var(--line);
        opacity:1;
        margin:8px 0 20px;
    }

    .project-form-page .text-danger{
        color:var(--clay) !important;
    }

    .project-form-page .btn-add{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .project-form-page .btn-add:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .project-form-page .btn-secondary{
        border:1px solid var(--line);
        border-radius:999px;
        color:var(--text-muted);
        font-size:.87rem;
        padding:10px 20px;
        background:#fff;
        font-weight:600;
    }

    .project-form-page .btn-secondary:hover{
        border-color:var(--emerald);
        color:var(--emerald);
        background:#fff;
    }

</style>

<div class="container-fluid project-form-page">

    <div class="mb-3">
        <a href="{{ route('projects.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            @if ($errors->any())

                <div class="alert alert-danger">

                    <ul class="mb-0">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif

            <form action="{{ route('projects.update', $project) }}"
                  method="POST" enctype="multipart/form-data">

                @csrf
                @method('PUT')

                @include('projects.form')

            </form>

        </div>

    </div>

</div>

@endsection