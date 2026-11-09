<div class="card login-history-card">

    <div class="card-header d-flex justify-content-between align-items-center">

        <div class="login-history-title">
            <i class="bi bi-clock-history me-2"></i>
            Historique des connexions
        </div>

        <button type="button"
                class="btn btn-gold"
                data-bs-toggle="modal"
                data-bs-target="#confirmLogoutOthers">

            <i class="bi bi-shield-lock me-1"></i>
            Tout déconnecter

        </button>

    </div>

    <div class="card-body">

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="login-stat">

                    <div class="login-stat-value">
                        {{ $stats['total'] }}
                    </div>

                    <div class="text-muted small mt-2">
                        Sessions totales
                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="login-stat">

                    <div class="login-stat-value login-stat-success">
                        {{ $stats['active'] }}
                    </div>

                    <div class="text-muted small mt-2">
                        Sessions actives
                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="login-stat">

                    <div class="login-stat-value login-stat-danger">
                        {{ $stats['failed_logins'] }}
                    </div>

                    <div class="text-muted small mt-2">
                        Échecs de connexion
                    </div>

                </div>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table login-history-table align-middle">

                <thead>

                    <tr>

                        <th>Date / Heure</th>

                        <th>Adresse IP</th>

                        <th>Statut</th>

                        <th>Durée</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($sessions as $session)

                        <tr>

                            <td>

                                <strong>

                                    {{ $session->created_at->format('d/m/Y H:i') }}

                                </strong>

                                @if($loop->first && $session->status === 'Active')

                                    <span class="badge badge-current ms-2">

                                        Actuelle

                                    </span>

                                @endif

                            </td>

                            <td>

                                {{ $session->ip_address ?? '-' }}

                            </td>

                            <td>

                                @if($session->status === 'Active')

                                    <span class="badge badge-session">

                                        Active

                                    </span>

                                @else

                                    <span class="badge badge-offline">

                                        Déconnectée

                                    </span>

                                @endif

                            </td>

                            <td>

                                {{ $session->formatted_duration }}

                            </td>

                        </tr>
                                            @empty

                        <tr>

                            <td colspan="4" class="text-center py-5 text-muted">

                                <i class="bi bi-clock-history fs-1 d-block mb-3"></i>

                                Aucune session enregistrée.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="login-footer mt-3">

            Seules les 10 dernières connexions sont affichées.

        </div>

    </div>

</div>

{{-- Modal de confirmation --}}
<div class="modal fade" id="confirmLogoutOthers" tabindex="-1" aria-labelledby="confirmLogoutOthersLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form method="POST" action="{{ route('profile.logout-other-sessions') }}">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title" id="confirmLogoutOthersLabel">

                        <i class="bi bi-shield-lock me-2"></i>

                        Déconnecter toutes les autres sessions

                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Fermer">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="alert alert-warning">

                        Cette action déconnectera toutes vos autres sessions actives.
                        Votre session actuelle restera ouverte.

                    </div>

                    <div class="mb-3">

                        <label for="logout_other_sessions_password"
                               class="form-label fw-semibold">

                            Mot de passe actuel

                        </label>

                        <input
                            id="logout_other_sessions_password"
                            name="password"
                            type="password"
                            class="form-control @error('password','logoutOtherSessions') is-invalid @enderror"
                            placeholder="Entrez votre mot de passe">

                        @error('password','logoutOtherSessions')

                            <div class="invalid-feedback">

                                {{ $message }}

                            </div>

                        @enderror

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                        Annuler

                    </button>

                    <button type="submit"
                            class="btn btn-danger">

                        <i class="bi bi-box-arrow-right me-1"></i>

                        Déconnecter

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
@if ($errors->logoutOtherSessions->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const modal = new bootstrap.Modal(
                document.getElementById('confirmLogoutOthers')
            );

            modal.show();

        });
    </script>
@endif

@if (session('status') === 'other-sessions-logged-out')

    <div class="alert alert-success mt-3 d-flex align-items-center">

        <i class="bi bi-check-circle-fill me-2"></i>

        Toutes les autres sessions ont été déconnectées avec succès.

    </div>

@endif
<style>
/* ==========================================================
   HISTORIQUE DES CONNEXIONS
========================================================== */

.login-history-card{
    border:1px solid var(--line);
    border-left:3px solid var(--gold);
    border-radius:14px;
    overflow:hidden;
    background:#fff;
    box-shadow:none;
}

.login-history-card .card-header{
    background:var(--porcelain);
    border-bottom:1px solid var(--line);
    padding:18px 24px;
}

.login-history-title{
    display:flex;
    align-items:center;
    font-size:1rem;
    font-weight:700;
    color:var(--emerald);
}

.login-history-title i{
    color:var(--gold);
    font-size:1.15rem;
}

.btn-gold{
    background:var(--gold);
    color:#1C2420;
    border:none;
    border-radius:10px;
    padding:.55rem 1rem;
    font-weight:600;
    transition:.25s;
}

.btn-gold:hover{
    background:var(--gold-light);
    color:#1C2420;
    transform:translateY(-2px);
}

.btn-gold:focus{
    box-shadow:none;
}

/* ==========================
   Statistiques
========================== */

.login-stat{
    background:var(--porcelain);
    border:1px solid var(--line);
    border-radius:12px;
    padding:22px;
    text-align:center;
    transition:.25s;
    height:100%;
}

.login-stat:hover{
    transform:translateY(-3px);
    box-shadow:0 12px 24px rgba(0,0,0,.06);
}

.login-stat-value{
    font-size:2rem;
    font-weight:700;
    color:var(--emerald);
    line-height:1;
}

.login-stat-success{
    color:#2E4F3F;
}

.login-stat-danger{
    color:var(--clay);
}

/* ==========================
   Tableau
========================== */

.login-history-table{
    margin-bottom:0;
}

.login-history-table thead{
    background:var(--porcelain);
}

.login-history-table th{
    color:var(--text-muted);
    font-size:.82rem;
    font-weight:600;
    border:none;
    border-bottom:1px solid var(--line);
    padding:15px;
}

.login-history-table td{
    color:var(--text);
    padding:16px 15px;
    border-color:var(--line);
}

.login-history-table tbody tr{
    transition:.2s;
}

.login-history-table tbody tr:hover{
    background:#FAFAF7;
}

/* ==========================
   Badges
========================== */

.badge-session{
    background:#EAF3EC;
    color:var(--emerald);
    font-weight:600;
    border-radius:999px;
    padding:6px 14px;
}

.badge-offline{
    background:#ECECEA;
    color:#666;
    font-weight:600;
    border-radius:999px;
    padding:6px 14px;
}

.badge-current{
    background:var(--gold);
    color:#1C2420;
    font-weight:700;
    border-radius:999px;
    padding:6px 12px;
}

/* ==========================
   Pied de carte
========================== */

.login-footer{
    border-top:1px solid var(--line);
    margin-top:20px;
    padding-top:16px;
    font-size:.82rem;
    color:var(--text-muted);
}

/* ==========================
   Modal
========================== */

.modal-content{
    border:none;
    border-radius:14px;
    overflow:hidden;
}

.modal-header{
    background:var(--porcelain);
    border-bottom:1px solid var(--line);
}

.modal-title{
    color:var(--emerald);
    font-weight:700;
}

.modal-title i{
    color:var(--gold);
}

.modal-footer{
    border-top:1px solid var(--line);
}

.form-control{
    border:1px solid var(--line);
    border-radius:10px;
    box-shadow:none;
}

.form-control:focus{
    border-color:var(--gold);
    box-shadow:0 0 0 .15rem rgba(201,162,39,.25);
}

.btn-danger{
    background:#B5533C;
    border-color:#B5533C;
}

.btn-danger:hover{
    background:#94412D;
    border-color:#94412D;
}

.alert-warning{
    background:#FFF8E5;
    border:1px solid #F0D98A;
    color:#7A5A00;
}

.alert-success{
    background:#EAF3EC;
    border:1px solid #BFD9C6;
    color:var(--emerald);
    border-radius:10px;
}

/* ==========================
   Responsive
========================== */

@media (max-width:768px){

    .login-history-card .card-header{
        flex-direction:column;
        align-items:flex-start !important;
        gap:12px;
    }

    .btn-gold{
        width:100%;
    }

    .login-stat{
        margin-bottom:12px;
    }

    .login-history-table th,
    .login-history-table td{
        white-space:nowrap;
    }

}
</style>