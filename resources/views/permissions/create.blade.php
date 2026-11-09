@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Ajouter une permission')
@section('content')

<style>

    .permission-form-page{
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

    .permission-form-page .btn-back{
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

    .permission-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .permission-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .permission-form-page .card-body{
        padding:28px;
    }

    .permission-form-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    .permission-form-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .permission-form-page .form-control:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .permission-form-page .form-control[readonly]{
        background:#EFEFEA;
        color:var(--text-muted);
    }

    .permission-form-page .text-danger{
        font-size:.8rem;
        color:var(--clay) !important;
        margin-top:4px;
    }

    .permission-form-page .btn-save{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .permission-form-page .btn-save:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

</style>

<div class="container-fluid permission-form-page">

    <div class="mb-3">
        <a href="{{ route('permissions.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <form action="{{ route('permissions.store') }}" method="POST">

        @csrf

        <div class="card">

            <div class="card-body">

                <div class="mb-3">

                    <label class="form-label">
                        Nom de la permission
                    </label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           placeholder="Ex: create-client"
                           value="{{ old('name') }}">

                    @error('name')
                        <div class="text-danger">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Guard
                    </label>

                    <input type="text"
                           name="guard_name"
                           class="form-control"
                           value="web"
                           readonly>

                </div>

                <button class="btn btn-save">
                    <i class="bi bi-check-circle"></i>
                    Enregistrer
                </button>

            </div>

        </div>

    </form>

</div>

@endsection