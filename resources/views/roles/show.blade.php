@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Détails du rôle')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .role-show-page{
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

    .role-show-page .btn-back{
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

    .role-show-page .btn-back i{
        font-size:1rem;
    }

    .role-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .role-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .role-show-page .card-body{
        padding:28px;
    }

    .role-show-page .table{
        border:1px solid var(--line);
        border-radius:10px;
        overflow:hidden;
    }

    .role-show-page .table th{
        width:30%;
        font-size:.8rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
        background:var(--porcelain);
        border-color:var(--line);
        vertical-align:middle;
    }

    .role-show-page .table td{
        font-size:.92rem;
        color:var(--text);
        border-color:var(--line);
        vertical-align:middle;
    }

    /* ---- Badges ---- */

    .role-show-page .badge.bg-primary{
        background:var(--emerald) !important;
        color:#fff !important;
    }

    .role-show-page .badge.bg-secondary{
        background:#4E5B54 !important;
        color:#fff !important;
    }

    .role-show-page .badge{
        font-weight:600;
        font-size:.78rem;
        padding:6px 10px;
        border-radius:999px;
        letter-spacing:.01em;
        margin-right:4px;
    }

    /* ---- Boutons ---- */

    .role-show-page .btn-edit{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .role-show-page .btn-edit:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

</style>

<div class="container-fluid role-show-page">

    <div class="mb-3">
        <a href="{{ route('roles.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <table class="table">

                <tr>

                    <th>Nom du rôle</th>

                    <td>{{ $role->name }}</td>

                </tr>

                <tr>

                    <th>Permissions</th>

                    <td>

                        @forelse($role->permissions as $permission)

                            <span class="badge bg-primary mb-1">

                                {{ $permission->name }}

                            </span>

                        @empty

                            <span class="badge bg-secondary">

                                Aucune permission

                            </span>

                        @endforelse

                    </td>

                </tr>

                <tr>

                    <th>Date de création</th>

                    <td>{{ $role->created_at }}</td>

                </tr>

                <tr>

                    <th>Dernière modification</th>

                    <td>{{ $role->updated_at }}</td>

                </tr>

            </table>

            <a href="{{ route('roles.edit',$role->id) }}"
               class="btn btn-edit">

                <i class="bi bi-pencil-square"></i>
                Modifier

            </a>

        </div>

    </div>

</div>

@endsection