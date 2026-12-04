@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', "Détails de l'utilisateur")
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .user-show-page{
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

    .user-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .user-show-page .card-body{
        padding:24px;
    }

    /* ---- Boutons ---- */

    .user-show-page .btn-back{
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

    .user-show-page .btn-back i{
        font-size:1rem;
    }

    .user-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .user-show-page .btn-edit{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
        font-size:.88rem;
    }

    .user-show-page .btn-edit:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    /* ---- Carte profil ---- */

    .user-show-page .profile-avatar{
        width:150px;
        height:150px;
        object-fit:cover;
        border:3px solid var(--gold-light) !important;
    }

    .user-show-page .profile-name{
        color:var(--emerald);
        font-weight:700;
    }

    .user-show-page .profile-email{
        color:var(--text-muted);
        font-size:.88rem;
    }

    .user-show-page .table-borderless th{
        font-size:.78rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.02em;
    }

    .user-show-page .table-borderless td{
        font-size:.9rem;
        color:var(--text);
    }

    /* ---- Badges ---- */

    .user-show-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .user-show-page .badge.bg-primary{
        background:var(--emerald) !important;
        color:#fff !important;
    }

    .user-show-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .user-show-page .badge.bg-warning{
        background:var(--gold) !important;
        color:#1C2420 !important;
    }

    .user-show-page .badge.bg-secondary{
        background:#4E5B54 !important;
        color:#fff !important;
    }

    .user-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 10px;
        border-radius:999px;
        letter-spacing:.01em;
    }

    /* ---- Onglets ---- */

    .user-show-page .card-header{
        background:var(--card);
        border-bottom:1px solid var(--line);
        padding:0 18px;
    }

    .user-show-page .nav-tabs{
        border-bottom:none;
    }

    .user-show-page .nav-tabs .nav-link{
        border:none;
        border-bottom:2px solid transparent;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        padding:14px 16px;
        background:transparent;
        border-radius:0;
    }

    .user-show-page .nav-tabs .nav-link:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold-light);
    }

    .user-show-page .nav-tabs .nav-link.active{
        color:var(--emerald);
        background:transparent;
        border-bottom-color:var(--gold);
    }

    /* ---- Tableaux des onglets ---- */

    .user-show-page .table thead tr{
        background:#212529 !important;
    }

    .user-show-page .table thead th{
        color:#000 !important;
        font-weight:700;
        font-size:.85rem;
        text-transform:uppercase;
        border-bottom:2px solid #000;
    }

    .user-show-page .table tbody td{
        padding:12px;
        font-size:.9rem;
        vertical-align:middle;
        color:var(--text);
        border-color:var(--line);
    }

    .user-show-page .table tbody tr:hover{
        background:rgba(201,162,39,.06);
    }

</style>

<div class="container-fluid user-show-page">

    <div class="mb-2">
        <span style="font-family:'Space Mono',monospace; font-size:.68rem; letter-spacing:.1em; text-transform:uppercase; color:var(--clay);">
            Annuaire
        </span>
    </div>

    <div class="mb-4">
        <a href="{{ route('users.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="row">

        {{-- Colonne gauche : carte profil --}}
        <div class="col-md-4">

            <div class="card">

                <div class="card-body text-center">

                    @if($user->avatar)

                        <img src="{{ asset('storage/'.$user->avatar) }}"
                             class="rounded-circle profile-avatar mb-3">

                    @else

                        <img src="{{ asset('images/default-avatar.png') }}"
                             class="rounded-circle profile-avatar mb-3">

                    @endif

                    <h4 class="mb-0 profile-name">{{ $user->name }}</h4>

                    <p class="profile-email">{{ $user->email }}</p>

                    @if($user->getRoleNames()->count())
                        @foreach($user->getRoleNames() as $role)
                            <span class="badge bg-primary mb-2">{{ $role }}</span>
                        @endforeach
                    @else
                        <span class="badge bg-secondary mb-2">Aucun rôle</span>
                    @endif

                    <table class="table table-borderless text-start mt-3 mb-0">

                        <tr>
                            <th width="40%">Téléphone</th>
                            <td>{{ $user->phone ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th>Adresse</th>
                            <td>{{ $user->address ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th>Date de naissance</th>
                            <td>{{ $user->birth_date ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th>Sexe</th>
                            <td>{{ $user->gender ?? '-' }}</td>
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
                            <th>MFA (2FA)</th>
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
                        </tr>
                        <tr>
                            <th>Créé le</th>
                            <td>{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th>Modifié le</th>
                            <td>{{ $user->updated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>

                    </table>

                    <a href="{{ route('users.edit',$user->id) }}" class="btn btn-edit w-100 mt-2">
                        <i class="bi bi-pencil-square"></i>
                        Modifier
                    </a>

                </div>

            </div>

        </div>

        {{-- Colonne droite : onglets --}}
        <div class="col-md-8">

            <div class="card">

                <div class="card-header">

                    <ul class="nav nav-tabs card-header-tabs" id="userTabs" role="tablist">

                        <li class="nav-item" role="presentation">
                            <button class="nav-link active"
                                    id="sessions-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#sessions"
                                    type="button"
                                    role="tab">
                                Sessions
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link"
                                    id="tentatives-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#tentatives-connexion"
                                    type="button"
                                    role="tab">
                                Tentatives de connexion
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link"
                                    id="historique-mdp-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#historique-mdp"
                                    type="button"
                                    role="tab">
                                Historique MDP
                            </button>
                        </li>

                        <li class="nav-item" role="presentation">
                            <button class="nav-link"
                                    id="activites-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#activites-recentes"
                                    type="button"
                                    role="tab">
                                Activités récentes
                            </button>
                        </li>

                    </ul>

                </div>

                <div class="card-body">

                    <div class="tab-content" id="userTabsContent">

                        {{-- Onglet Sessions --}}
                        <div class="tab-pane fade show active" id="sessions" role="tabpanel">

                            <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Connexion</th>
                                        <th>Déconnexion</th>
                                        <th>IP</th>
                                        <th>Durée</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($user->loginHistories as $session)
                                    <tr>
                                        <td>{{ $session->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $session->logout_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $session->ip_address ?? '-' }}</td>
                                        <td>{{ $session->formatted_duration }}</td>
                                        <td>
                                            <span class="badge bg-secondary">{{ $session->status ?? '-' }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4" style="color:var(--text-muted);">Aucune session enregistrée.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            </div>

                        </div>

                        {{-- Onglet Tentatives de connexion --}}
                        <div class="tab-pane fade" id="tentatives-connexion" role="tabpanel">

                            <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>IP</th>
                                        <th>Résultat</th>
                                        <th>Raison échec</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($loginAttempts as $attempt)
                                    <tr>
                                        <td>{{ $attempt->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $attempt->ip_address ?? '-' }}</td>
                                        <td>
                                            @if($attempt->status === 'success')
                                                <span class="badge bg-success">Succès</span>
                                            @else
                                                <span class="badge bg-danger">Échec</span>
                                            @endif
                                        </td>
                                        <td>{{ $attempt->reason ?? '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4" style="color:var(--text-muted);">Aucune tentative enregistrée.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            </div>

                        </div>

                        {{-- Onglet Historique MDP --}}
                        <div class="tab-pane fade" id="historique-mdp" role="tabpanel">

                            <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>IP</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($passwordHistory ?? [] as $entry)
                                    <tr>
                                        <td>{{ $entry->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $entry->ip_address ?? '-' }}</td>
                                        <td>{{ $entry->reason ?? 'Mot de passe changé' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4" style="color:var(--text-muted);">Aucun changement enregistré.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            </div>

                        </div>

                        {{-- Onglet Activités récentes --}}
                        <div class="tab-pane fade" id="activites-recentes" role="tabpanel">

                            <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Action</th>
                                        <th>Détails</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentActivities ?? [] as $activity)
                                    <tr>
                                        <td>{{ $activity->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $activity->action }}</td>
                                        <td>
                                            <small class="text-muted">
                                                {{ \Illuminate\Support\Str::limit(json_encode($activity->details), 40) }}
                                            </small>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4" style="color:var(--text-muted);">Aucune activité récente.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection