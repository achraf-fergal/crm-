<style>
    .security-tab{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --gold:#C9A227;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .security-tab h5{
        color:var(--text);
        font-weight:700;
    }

    .security-tab .form-label{
        color:var(--text);
        font-size:.88rem;
        font-weight:600;
    }

    .security-tab .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
    }

    .security-tab .form-control:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .security-tab .btn-save{
        background:var(--emerald);
        border:none;
        color:#fff;
        font-weight:600;
        font-size:.87rem;
        border-radius:999px;
        padding:10px 22px;
    }

    .security-tab .btn-save:hover{
        background:var(--emerald-2);
        color:#fff;
    }

    /* ---- Bloc MFA ---- */

    .mfa-security-block{
        background:var(--porcelain);
        border:1px solid var(--line);
        border-left:3px solid var(--gold);
        border-radius:14px;
        padding:20px 22px;
    }

    .mfa-security-block .mfa-title{
        font-weight:700;
        font-size:1rem;
        color:var(--emerald);
        display:flex;
        align-items:center;
        gap:8px;
    }

    .mfa-security-block .mfa-badge{
        font-weight:700;
        font-size:.74rem;
        padding:6px 14px;
        border-radius:999px;
        display:inline-flex;
        align-items:center;
        gap:5px;
        letter-spacing:.01em;
    }

    .mfa-security-block .mfa-badge-on{
        background:#2E7D5B;
        color:#fff;
    }

    .mfa-security-block .mfa-badge-pending{
        background:var(--gold);
        color:var(--emerald);
    }

    .mfa-security-block .mfa-badge-off{
        background:#8C3F2C;
        color:#fff;
    }

    .mfa-security-block .mfa-desc{
        color:var(--text-muted);
        font-size:.88rem;
        margin:12px 0 16px;
    }

    .mfa-security-block .btn-mfa-action{
        background:var(--emerald);
        border:none;
        color:#fff;
        font-weight:600;
        font-size:.87rem;
        border-radius:999px;
        padding:9px 22px;
        display:inline-flex;
        align-items:center;
        gap:6px;
    }

    .mfa-security-block .btn-mfa-action:hover{
        background:var(--emerald-2);
        color:#fff;
    }
</style>

<div class="security-tab">

    <h5 class="mb-1">Changer le mot de passe</h5>
    <p class="text-muted small mb-4">Utilisez un mot de passe long et unique pour rester en sécurité.</p>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label">Mot de passe actuel</label>
            <input id="update_password_current_password" name="current_password" type="password"
                   class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
                   autocomplete="current-password">
            @error('current_password', 'updatePassword')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="update_password_password" class="form-label">Nouveau mot de passe</label>
            <input id="update_password_password" name="password" type="password"
                   class="form-control @error('password', 'updatePassword') is-invalid @enderror"
                   autocomplete="new-password">
            @error('password', 'updatePassword')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="update_password_password_confirmation" class="form-label">Confirmer le mot de passe</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                   class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror"
                   autocomplete="new-password">
            @error('password_confirmation', 'updatePassword')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="submit" class="btn btn-save">Enregistrer</button>

            @if (session('status') === 'password-updated')
                <span class="text-success small">Enregistré.</span>
            @endif
        </div>

    </form>

    <hr class="my-4" style="border-color:#E4E4DE;">

    {{-- --- Bloc MFA --- --}}
    <div class="mfa-security-block">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">

            <div class="mfa-title">
                <i class="bi bi-shield-lock"></i>
                Authentification à deux facteurs
            </div>

            @if($user->two_factor_confirmed_at)
                <span class="mfa-badge mfa-badge-on">
                    <i class="bi bi-shield-check"></i> Activé
                </span>
            @elseif($user->mfa_enabled)
                <span class="mfa-badge mfa-badge-pending">
                    <i class="bi bi-clock-history"></i> En attente
                </span>
            @else
                <span class="mfa-badge mfa-badge-off">
                    <i class="bi bi-shield-x"></i> Désactivé
                </span>
            @endif

        </div>

        <p class="mfa-desc mb-3">
            @if($user->two_factor_confirmed_at)
                Le MFA est actif sur votre compte. Vous pouvez le gérer ou le désactiver.
            @elseif($user->mfa_enabled)
                Le MFA est obligatoire sur votre compte, mais vous ne l'avez pas encore configuré.
            @else
                Protégez votre compte en activant l'authentification à deux facteurs.
            @endif
        </p>

        <a href="{{ route('security.index') }}" class="btn btn-mfa-action">
            @if($user->two_factor_confirmed_at)
                <i class="bi bi-gear"></i> Gérer le MFA
            @else
                <i class="bi bi-shield-plus"></i> {{ $user->mfa_enabled ? 'Configurer le MFA' : 'Activer le MFA' }}
            @endif
        </a>

    </div>

</div>