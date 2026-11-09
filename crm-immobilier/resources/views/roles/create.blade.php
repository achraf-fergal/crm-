@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Ajouter un rôle')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .role-form-page{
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

    .role-form-page .btn-back{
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

    .role-form-page .btn-back i{
        font-size:1rem;
    }

    .role-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .role-form-page .alert-danger{
        background:#F6E4DD;
        border:1px solid #E3BBAC;
        color:var(--clay);
        border-radius:10px;
    }

    .role-form-page .alert-danger ul{
        margin-bottom:0;
        padding-left:1.2rem;
    }

    .role-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .role-form-page .card-body{
        padding:28px;
    }

    .role-form-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    .role-form-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .role-form-page .form-control:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    /* ---- Permissions ---- */

    .role-form-page .permission-box{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        background:var(--porcelain);
        height:100%;
        transition:border-color .15s ease, background .15s ease;
    }

    .role-form-page .permission-box:hover{
        border-color:var(--gold-light);
    }

    .role-form-page .form-check-input{
        border:1px solid var(--line);
    }

    .role-form-page .form-check-input:checked{
        background-color:var(--emerald);
        border-color:var(--emerald);
    }

    .role-form-page .form-check-input:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
    }

    .role-form-page .form-check-label{
        font-size:.87rem;
        color:var(--text);
    }

    /* ---- Boutons ---- */

    .role-form-page .btn-save{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .role-form-page .btn-save:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .role-form-page .btn-clear{
        border:1px solid var(--line);
        border-radius:999px;
        color:var(--text-muted);
        font-size:.87rem;
        padding:10px 20px;
        background:#fff;
    }

    .role-form-page .btn-clear:hover{
        border-color:var(--clay);
        color:var(--clay);
    }

</style>

<div class="container-fluid role-form-page">

    <div class="mb-3">
        <a href="{{ route('roles.index') }}" class="btn-back">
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

            <form action="{{ route('roles.store') }}" method="POST">

                @csrf

                <!-- Nom du rôle -->

                <div class="mb-4">

                    <label class="form-label">

                        Nom du rôle

                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="{{ old('name') }}"
                        placeholder="Ex : Administrateur">

                </div>

                <!-- Permissions -->

                <div class="mb-4">

                    <label class="form-label">

                        Permissions

                    </label>

                    <div class="row">

                        @foreach($permissions as $permission)

                            <div class="col-md-4 col-sm-6 mb-2">

                                <div class="permission-box">

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->name }}"
                                            id="permission{{ $permission->id }}"

                                            {{ in_array($permission->name, old('permissions', [])) ? 'checked' : '' }}>

                                        <label
                                            class="form-check-label"
                                            for="permission{{ $permission->id }}">

                                            {{ $permission->name }}

                                        </label>

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>

                <div class="text-end">

                    <button type="submit" class="btn btn-save">

                        <i class="bi bi-check-circle"></i>
                        Enregistrer

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection