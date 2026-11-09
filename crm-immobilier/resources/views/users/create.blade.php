@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Ajouter un utilisateur')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .user-form-page{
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

    .user-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .user-form-page .card-header{
        background:var(--card);
        border-bottom:1px solid var(--line);
        padding:18px 22px;
    }

    .user-form-page .card-header h3{
        margin:0;
        font-size:1.05rem;
        font-weight:700;
        color:var(--emerald);
    }

    .user-form-page .card-body{
        padding:24px;
    }

    .user-form-page label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
        margin-bottom:6px;
        display:inline-block;
    }

    .user-form-page .form-control,
    .user-form-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .user-form-page .form-control:focus,
    .user-form-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .user-form-page .form-control[type="file"]{
        padding:8px 14px;
    }

    .user-form-page small.text-danger{
        display:block;
        margin-top:4px;
        font-size:.78rem;
        color:var(--clay) !important;
    }

    /* ---- Boutons ---- */

    .user-form-page .btn-add{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .user-form-page .btn-add:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .user-form-page .btn-back{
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

    .user-form-page .btn-back i{
        font-size:1rem;
    }

    .user-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

</style>

<div class="container-fluid user-form-page">

    <div class="mb-3">
        <a href="{{ route('users.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">

                @csrf

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label>Nom</label>
                        <input type="text" name="name" class="form-control"
                            value="{{ old('name') }}">
                        @error('name')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                            value="{{ old('email') }}">
                        @error('email')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Téléphone</label>
                        <input type="text" name="phone" class="form-control"
                            value="{{ old('phone') }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Adresse</label>
                        <input type="text" name="address" class="form-control"
                            value="{{ old('address') }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Date de naissance</label>
                        <input type="date" name="birth_date" class="form-control"
                            value="{{ old('birth_date') }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Sexe</label>

                        <select name="gender" class="form-select">

                            <option value="">Choisir</option>

                            <option value="Homme"
                                {{ old('gender')=='Homme'?'selected':'' }}>
                                Homme
                            </option>

                            <option value="Femme"
                                {{ old('gender')=='Femme'?'selected':'' }}>
                                Femme
                            </option>

                        </select>

                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Avatar</label>

                        <input type="file"
                            name="avatar"
                            class="form-control"
                            accept="image/*">

                    </div>

                    <div class="col-md-6 mb-3">
                        <label>Statut</label>

                        <select name="status" class="form-select">

                            <option value="1"
                                {{ old('status')==1?'selected':'' }}>
                                Actif
                            </option>

                            <option value="0"
                                {{ old('status')==0?'selected':'' }}>
                                Inactif
                            </option>

                        </select>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label>Rôle</label>

                        <select name="role" class="form-select">

                            <option value="">Choisir un rôle</option>

                            @foreach($roles as $role)

                                <option value="{{ $role->name }}"
                                    {{ old('role')==$role->name?'selected':'' }}>

                                    {{ $role->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label>Mot de passe</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control">

                    </div>

                    <div class="col-md-6 mb-3">

                        <label>Confirmer le mot de passe</label>

                        <input
                            type="password"
                            name="password_confirmation"
                            class="form-control">

                    </div>

                </div>

                <div class="d-flex gap-2">

                    <button class="btn btn-add">
                        <i class="bi bi-check-circle"></i>
                        Enregistrer
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection