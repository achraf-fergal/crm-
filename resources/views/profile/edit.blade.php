@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Mon profil')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) — cohérent avec users/index */
    .profile-page{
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

    /* ---- Cartes ---- */

    .profile-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .profile-page .card-body{
        padding:24px;
    }

    /* ---- Carte profil (colonne gauche) ---- */

    .profile-card img.rounded-circle{
        width:140px;
        height:140px;
        object-fit:cover;
        border:3px solid var(--gold-light) !important;
        box-shadow:none !important;
    }

    .profile-card h4{
        color:var(--text);
        font-weight:700;
        margin-top:4px;
    }

    .profile-card .profile-email{
        color:var(--text-muted);
        font-size:.88rem;
    }

    .profile-card .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 14px;
        border-radius:999px;
        letter-spacing:.01em;
    }

    .profile-card .badge.bg-danger{ background:#8C3F2C !important; color:#fff !important; }
    .profile-card .badge.bg-primary{ background:var(--emerald) !important; color:#fff !important; }
    .profile-card .badge.bg-success{ background:#2E4F3F !important; color:#fff !important; }
    .profile-card .badge.bg-warning{ background:var(--gold) !important; color:#1C2420 !important; }
    .profile-card .badge.bg-secondary{ background:#4E5B54 !important; color:#fff !important; }

    .profile-card .info-table{
        margin-top:10px;
    }

    .profile-card .info-table th{
        color:var(--text-muted);
        font-weight:600;
        font-size:.85rem;
        border:none;
        padding:8px 0;
    }

    .profile-card .info-table td{
        color:var(--text);
        font-size:.88rem;
        border:none;
        padding:8px 0;
    }

    /* ---- Onglets ---- */

    .profile-page .card-header{
        background:var(--card);
        border-bottom:1px solid var(--line);
        padding:0 18px;
    }

    .profile-page .nav-tabs{
        border-bottom:none;
    }

    .profile-page .nav-tabs .nav-link{
        border:none;
        color:var(--text-muted);
        font-weight:600;
        font-size:.9rem;
        padding:16px 18px;
        border-bottom:3px solid transparent;
        border-radius:0;
    }

    .profile-page .nav-tabs .nav-link:hover{
        color:var(--emerald);
    }

    .profile-page .nav-tabs .nav-link.active{
        color:var(--emerald);
        border-bottom:3px solid var(--gold);
        background:transparent;
    }

    .profile-page .nav-tabs .nav-link.text-danger{
        color:var(--clay) !important;
    }

    .profile-page .nav-tabs .nav-link.text-danger:hover,
    .profile-page .nav-tabs .nav-link.text-danger.active{
        color:var(--clay) !important;
        border-bottom-color:var(--clay);
    }

    /* ---- Eyebrow style (comme "Annuaire" sur la page users) ---- */

    .profile-eyebrow{
        font-family:'Space Mono',monospace;
        font-size:.68rem;
        letter-spacing:.1em;
        text-transform:uppercase;
        color:var(--clay);
        display:block;
        margin-bottom:6px;
    }

</style>

<div class="container-fluid profile-page">

    @if(session('status') === 'password-updated')
        <div class="alert alert-success alert-dismissible fade show" style="background:#EAF3EC;border:1px solid #BFD9C6;color:var(--emerald);border-radius:10px;">
            Mot de passe mis à jour avec succès.
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <span class="profile-eyebrow">Compte</span>

    <div class="row">

        {{-- Colonne gauche : carte profil --}}
        <div class="col-md-4">

            <div class="card profile-card">

                <div class="card-body text-center">


                    <h4 class="mb-0">{{ $user->name }}</h4>
                    <p class="profile-email mb-2">{{ $user->email }}</p>

                    @if($user->getRoleNames()->count())
                        @foreach($user->getRoleNames() as $role)
                            @php
                                $roleColor = match($role) {
                                    'Super Administrateur' => 'danger',
                                    'Administrateur' => 'primary',
                                    'Commercial' => 'success',
                                    'Comptable' => 'warning',
                                    default => 'secondary',
                                };
                            @endphp
                            <span class="badge bg-{{ $roleColor }} mb-2">{{ $role }}</span>
                        @endforeach
                    @endif

                    <table class="table table-borderless info-table text-start mt-2 mb-0">
                        <tr>
                            <th width="45%">Téléphone</th>
                            <td>{{ $user->phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Statut</th>
                            <td>
                                @if($user->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
    <th>Authentification 2FA</th>
    <td>
        @if($user->two_factor_confirmed_at)
            <span class="badge bg-success">
                <i class="bi bi-shield-check"></i>
                Activée
            </span>
        @else
            <span class="badge bg-secondary">
                <i class="bi bi-shield-x"></i>
                Désactivée
            </span>
        @endif
    </td>
</tr>
                        <tr>
                            <th>Dernière connexion</th>
                            <td>{{ $user->last_login_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    </table>

                </div>

            </div>

        </div>

        {{-- Colonne droite : onglets --}}
        <div class="col-md-8">

            <div class="card">

                <div class="card-header">

                    <ul class="nav nav-tabs" id="profileTabs" role="tablist">

                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#infos" type="button">
                                Informations
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#securite" type="button">
                                Sécurité
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#connexions" type="button">
                                Connexions
                            </button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link text-danger" data-bs-toggle="tab" data-bs-target="#compte" type="button">
                                Compte
                            </button>
                        </li>

                    </ul>

                </div>

                <div class="card-body">

                    <div class="tab-content">

                        <div class="tab-pane fade show active" id="infos">
                            @include('profile.partials.update-profile-information-form')
                        </div>

                        <div class="tab-pane fade" id="securite">
                            @include('profile.partials.update-password-form')
                        </div>

                        <div class="tab-pane fade" id="connexions">
                            @include('profile.partials.login-history')
                        </div>

                        <div class="tab-pane fade" id="compte">
                            @include('profile.partials.delete-user-form')
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection