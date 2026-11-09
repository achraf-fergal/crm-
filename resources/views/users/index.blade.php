@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Gestion des utilisateurs')
@section('content')

<style>

    .users-page{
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

    .users-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .users-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .users-page .btn-add-new{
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

    .users-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .users-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .users-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .users-page .form-control,
    .users-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .users-page .form-control:focus,
    .users-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .users-page .btn-filter{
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

    .users-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .users-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .users-page table{
        margin:0;
    }

    .users-page thead{
        background:var(--porcelain);
    }

    .users-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .users-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .users-page tbody tr:hover{
        background:var(--porcelain);
    }

    .users-page .table img.rounded-circle{
        width:44px;
        height:44px;
        object-fit:cover;
        border:2px solid var(--gold-light) !important;
        box-shadow:none !important;
    }

    .users-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .users-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .users-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .users-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .users-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .users-page .btn-mfa{
        border:none;
        border-radius:8px;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
    }

    .users-page .btn-mfa-success{
        background:#E4EEE6;
        color:var(--emerald);
    }

    .users-page .btn-mfa-success:hover{
        background:var(--emerald);
        color:#fff;
    }

    .users-page .btn-mfa-warning{
        background:#FBF1D9;
        color:#8A6A14;
    }

    .users-page .btn-mfa-warning:hover{
        background:var(--gold);
        color:var(--emerald);
    }

    .users-page .btn-mfa-danger{
        background:#F6E4DD;
        color:var(--clay);
    }

    .users-page .btn-mfa-danger:hover{
        background:var(--clay);
        color:#fff;
    }

    .users-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .users-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid users-page">


<div class="toolbar">

    @can('users.view')

    <div class="dropdown">

        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-download"></i> Exporter
        </button>

        <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="{{ route('users.export', 'csv') }}">CSV</a></li>
            <li><a class="dropdown-item" href="{{ route('users.export', 'xlsx') }}">Excel</a></li>
        </ul>

    </div>

    @endcan

    @can('users.create')

    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#importUsersModal">
        <i class="bi bi-upload"></i> Importer
    </button>

    <a href="{{ route('users.create') }}"
       class="btn-add-new">

        <i class="bi bi-plus-circle"></i>
        Ajouter un utilisateur

    </a>

    @endcan

</div>


<div class="filters-card">

<form method="GET"
      action="{{ route('users.index') }}"
      class="row g-3 align-items-end">

    <div class="col-md-4">
        <label>Recherche</label>
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Nom, email ou téléphone..."
            value="{{ request('search') }}">
    </div>

    <div class="col-md-3">
        <label>Rôle</label>
        <select name="role_id" class="form-select">
            <option value="">Tous les rôles</option>
            @foreach($roles as $role)
                <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>
                    {{ $role->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label>Statut</label>
        <select name="status" class="form-select">
            <option value="">Tous</option>
            <option value="1" @selected((string) $status === '1')>Actif</option>
            <option value="0" @selected((string) $status === '0')>Inactif</option>
        </select>
    </div>

    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn-filter flex-fill">
            <i class="bi bi-funnel"></i>
        </button>
        <a href="{{ route('users.index') }}" class="btn-filter flex-fill text-center">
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

    <th width="40">
        <input type="checkbox" id="checkAll">
    </th>

    <th>ID</th>

    <th>Avatar</th>

    <th>Nom</th>

    <th>Email</th>

    <th>Téléphone</th>

    <th>Rôle</th>

    <th>Statut</th>

    <th>MFA</th>

    <th>Connexion</th>

    <th>Dernière connexion</th>

    <th class="text-center">Actions</th>

</tr>

</thead>

<tbody>

@forelse($users as $user)

<tr>

    <td>

        <input
            type="checkbox"
            name="users[]"
            value="{{ $user->id }}">

    </td>

    <td>{{ $user->id }}</td>

    <td>

        @if($user->avatar)

            <img
                src="{{ asset('storage/'.$user->avatar) }}"
                class="rounded-circle">

        @else

            <img
                src="{{ asset('images/default-avatar.png') }}"
                class="rounded-circle">

        @endif

    </td>

    <td>

        <strong>{{ $user->name }}</strong>

    </td>

    <td>{{ $user->email }}</td>

    <td>

        {{ $user->phone ?? '-' }}

    </td>

    <td>

        @forelse($user->getRoleNames() as $role)

            @php

                $color = match($role) {

                    'Super Administrateur' => 'danger',

                    'Administrateur' => 'primary',

                    'Commercial' => 'success',

                    'Comptable' => 'warning',

                    default => 'secondary',

                };

            @endphp

            <span class="badge bg-{{ $color }}">

                {{ $role }}

            </span>

        @empty

            <span class="badge bg-secondary">

                Aucun

            </span>

        @endforelse

    </td>

    <td>

        @if($user->status)

            <span class="badge bg-success">

                Actif

            </span>

        @else

            <span class="badge bg-danger">

                Inactif

            </span>

        @endif

    </td>

    <td>

        @if($user->two_factor_confirmed_at)

            <span class="badge bg-success">
                <i class="bi bi-shield-check"></i>
                Activé
            </span>

        @else

            <span class="badge bg-secondary">
                <i class="bi bi-shield-x"></i>
                Désactivé
            </span>

        @endif

    </td>

    <td>

        @if($user->isOnline())

            <span class="badge bg-success">

                <i class="bi bi-circle-fill"></i>

                En ligne

            </span>

        @else

            <span class="badge bg-secondary">

                <i class="bi bi-circle"></i>

                Hors ligne

            </span>

        @endif

    </td>

    <td>

        @if($user->last_login_at)

            {{ $user->last_login_at->format('d/m/Y H:i') }}

        @else

            -

        @endif

    </td>

    <td class="text-center">

        <div class="d-inline-flex gap-1">

            @can('users.view')

            <a href="{{ route('users.show',$user->id) }}"
               class="btn btn-info btn-sm"
               title="Voir">

                <i class="bi bi-eye"></i>

            </a>

            @endcan

            @can('users.edit')

            <a href="{{ route('users.edit',$user->id) }}"
               class="btn btn-warning btn-sm"
               title="Modifier">

                <i class="bi bi-pencil-square"></i>

            </a>

            @endcan

            @can('mfa.manage')

                @if($user->two_factor_confirmed_at)

                    <form action="{{ route('users.disableMfa', $user->id) }}"
                          method="POST"
                          class="d-inline"
                          onsubmit="return confirm('Désactiver le MFA de cet utilisateur ?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-mfa btn-mfa-danger btn-sm" title="Désactiver le MFA">
                            <i class="bi bi-shield-slash"></i>
                        </button>
                    </form>

                @elseif($user->mfa_enabled)

                    <form action="{{ route('users.disableMfa', $user->id) }}"
                          method="POST"
                          class="d-inline"
                          onsubmit="return confirm('Annuler l\'obligation MFA pour cet utilisateur ?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-mfa btn-mfa-warning btn-sm" title="MFA obligatoire — en attente, cliquer pour annuler">
                            <i class="bi bi-clock-history"></i>
                        </button>
                    </form>

                @else

                    <form action="{{ route('users.enableMfa', $user->id) }}"
                          method="POST"
                          class="d-inline"
                          onsubmit="return confirm('Rendre le MFA obligatoire pour cet utilisateur ?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-mfa btn-mfa-success btn-sm" title="Activer MFA obligatoire">
                            <i class="bi bi-shield-plus"></i>
                        </button>
                    </form>

                @endif

            @endcan

            @can('delete', $user)

            <form action="{{ route('users.destroy',$user->id) }}"
                  method="POST"
                  class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="btn btn-danger btn-sm"
                        title="Supprimer"
                        onclick="return confirm('Supprimer cet utilisateur ?')">
                    <i class="bi bi-trash"></i>
                </button>
            </form>

            @endcan

        </div>

    </td>

</tr>

@empty

<tr>

    <td colspan="12" class="text-center py-5">

        <i class="bi bi-inbox fs-3 d-block mb-2"></i>

        Aucun utilisateur trouvé.

    </td>

</tr>

@endforelse

</tbody>

</table>

</div>

</div>

@if($users->hasPages())

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

    <div class="text-muted small">

        Affichage de

        <strong>{{ $users->firstItem() }}</strong>

        à

        <strong>{{ $users->lastItem() }}</strong>

        sur

        <strong>{{ $users->total() }}</strong>

        utilisateurs

    </div>

    <div>

        {{ $users->withQueryString()->links() }}

    </div>

</div>

@endif


</div>

<div class="modal fade" id="importUsersModal" tabindex="-1" aria-labelledby="importUsersModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('users.import') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="importUsersModalLabel">Importer des utilisateurs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Fichier accepté : CSV ou Excel (.xlsx).<br>
                    <a href="{{ route('users.import.template') }}">Télécharger le modèle CSV</a>.
                </p>
                <div class="mb-3">
                    <label for="users-import-file" class="form-label">Fichier</label>
                    <input type="file" name="file" id="users-import-file" class="form-control" accept=".csv,.xlsx,.xls" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Importer</button>
            </div>
        </form>
    </div>
</div>

@if(session('import_errors'))
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-warning text-dark">
            <strong class="me-auto">Erreurs d'import</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fermer"></button>
        </div>
        <div class="toast-body">
            <ul class="mb-0">
                @foreach(session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endif

<script>
    document.getElementById('checkAll').addEventListener('change', function () {
        document.querySelectorAll('input[name="users[]"]').forEach(cb => {
            cb.checked = this.checked;
        });
    });
</script>

@endsection
