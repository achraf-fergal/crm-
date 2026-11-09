@extends('layouts.admin-pro')
@section('page-eyebrow', 'Sécurité')
@section('page-title', 'Authentification à deux facteurs')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .mfa-page{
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

    .mfa-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .mfa-page .alert-warning{
        background:#FBF1D9;
        border:1px solid #E9D28F;
        color:#8A6A14;
        border-radius:10px;
    }

    .mfa-page .alert-info{
        background:#EAF1F0;
        border:1px solid #C7D9D4;
        color:var(--emerald-2);
        border-radius:10px;
    }

    /* ---- Intro ---- */

    .mfa-page .intro-row p{
        color:var(--text-muted);
        margin-top:8px;
        margin-bottom:0;
        max-width:640px;
    }

    /* ---- Badge de statut principal ---- */

    .mfa-page .badge-status{
        padding:10px 18px;
        border-radius:999px;
        font-size:.85rem;
        font-weight:700;
    }

    .mfa-page .badge-status.on{
        background:#2E4F3F;
        color:#fff;
    }

    .mfa-page .badge-status.off{
        background:#8C3F2C;
        color:#fff;
    }

    /* ---- Cartes ---- */

    .mfa-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .mfa-page .card-header{
        background:var(--card);
        border-bottom:1px solid var(--line);
        padding:16px 22px;
        font-weight:700;
        color:var(--emerald);
    }

    .mfa-page .card-body{
        padding:28px;
    }

    /* ---- Icône de statut ---- */

    .mfa-page .status-icon{
        width:64px;
        height:64px;
        border-radius:50%;
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:26px;
        margin:auto;
    }

    .mfa-page .status-icon.on{
        background:#E4EEE6;
        color:var(--emerald);
    }

    .mfa-page .status-icon.off{
        background:#F6E4DD;
        color:var(--clay);
    }

    .mfa-page h4.status-title.on{
        color:var(--emerald);
        font-weight:700;
    }

    .mfa-page h4.status-title.off{
        color:var(--clay);
        font-weight:700;
    }

    .mfa-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .mfa-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .mfa-page .badge.bg-warning{
        background:var(--gold) !important;
        color:#1C2420 !important;
    }

    .mfa-page .badge{
        font-weight:600;
        letter-spacing:.01em;
        border-radius:999px;
    }

    /* ---- Boutons d'action ---- */

    .mfa-page .btn-action{
        border-radius:999px;
        padding:11px 22px;
        font-weight:700;
        border:none;
        font-size:.88rem;
    }

    .mfa-page .btn-enable{
        background:#2E7D4F;
        color:#fff;
    }

    .mfa-page .btn-enable:hover{
        background:#256641;
        color:#fff;
    }

    .mfa-page .btn-disable{
        background:#C0392B;
        color:#fff;
        border:none !important;
    }

    .mfa-page .btn-disable:hover{
        background:#A5311F;
        color:#fff;
    }

    .mfa-page .btn-regenerate{
        background:#fff;
        color:#8A6A14;
        border:1px solid #E9D28F !important;
    }

    .mfa-page .btn-regenerate:hover{
        background:var(--gold);
        color:var(--emerald);
    }

    /* ---- Zone QR code ---- */

    .mfa-page .qr-box{
        border:1px solid var(--line);
        border-radius:14px;
        padding:22px;
        background:var(--porcelain);
    }

    .mfa-page .form-control,
    .mfa-page .form-control-lg{
        border:1px solid var(--line);
        border-radius:10px;
        background:var(--porcelain);
        color:var(--text);
    }

    .mfa-page .form-control:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .mfa-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    /* ---- Conseils / info-box ---- */

    .mfa-page .info-box{
        background:var(--porcelain);
        border:1px solid var(--line);
        border-radius:12px;
        padding:20px;
    }

    .mfa-page .info-box h5{
        font-weight:700;
        margin-bottom:10px;
        color:var(--text);
        font-size:.95rem;
    }

    .mfa-page .info-box p{
        color:var(--text-muted);
        margin-bottom:0;
        font-size:.87rem;
    }

    /* ---- Codes de récupération ---- */

    .mfa-page .recovery-code{
        border:1px solid var(--line);
        border-radius:10px;
        background:var(--porcelain);
        padding:12px 14px;
        display:flex;
        justify-content:space-between;
        align-items:center;
    }

    .mfa-page .recovery-code code{
        color:var(--emerald);
        font-size:.95rem;
    }

    .mfa-page .btn-copy{
        border:1px solid var(--line);
        border-radius:8px;
        background:#fff;
        color:var(--text-muted);
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
    }

    .mfa-page .btn-copy:hover{
        border-color:var(--gold);
        color:var(--emerald);
    }

    /* ---- Journal de sécurité ---- */

    .mfa-page .journal-box{
        border:1px solid var(--line);
        border-radius:14px;
        padding:24px;
        background:var(--porcelain);
        height:100%;
    }

    .mfa-page .journal-box h5{
        color:var(--text);
        font-size:.9rem;
        font-weight:700;
        margin-top:12px;
    }

</style>

<div class="container-fluid mfa-page">

    <div class="row align-items-center intro-row mb-4">

        <div class="col-lg-8">

            <p>

                Configurez l'authentification à deux facteurs afin de protéger votre compte contre les accès non autorisés.

            </p>

        </div>

        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">

            @if($enabled)

                <span class="badge-status on">

                    <i class="bi bi-check-circle-fill"></i>

                    MFA Activé

                </span>

            @else

                <span class="badge-status off">

                    <i class="bi bi-x-circle-fill"></i>

                    MFA Désactivé

                </span>

            @endif

        </div>

    </div>

    <div class="card mb-4">

        <div class="card-header">

            <i class="bi bi-shield-check"></i>

            État de l'authentification à deux facteurs

        </div>

        <div class="card-body">

            <div class="row align-items-center">

                <div class="col-lg-2 text-center mb-3 mb-lg-0">

                    @if($enabled)

                        <div class="status-icon on">

                            <i class="bi bi-shield-check"></i>

                        </div>

                    @else

                        <div class="status-icon off">

                            <i class="bi bi-shield-x"></i>

                        </div>

                    @endif

                </div>

                <div class="col-lg-7">

                    @if($enabled)

                        <h4 class="status-title on">

                            Authentification activée

                        </h4>

                        <p class="mb-2" style="color:var(--text-muted);">

                            Votre compte est protégé par une authentification
                            à deux facteurs.

                        </p>

                        @if($confirmed)

                            <span class="badge bg-success">

                                <i class="bi bi-check-circle-fill"></i>

                                Vérification confirmée

                            </span>

                        @else

                            <span class="badge bg-warning">

                                <i class="bi bi-exclamation-circle-fill"></i>

                                Confirmation en attente

                            </span>

                        @endif

                    @else

                        <h4 class="status-title off">

                            Authentification désactivée

                        </h4>

                        <p class="mb-0" style="color:var(--text-muted);">

                            Activez l'authentification à deux facteurs afin
                            de renforcer la sécurité de votre compte.

                        </p>

                    @endif

                </div>

                <div class="col-lg-3 text-lg-end mt-3 mt-lg-0">

                    @if(!$enabled)

                        <form method="POST"
                              action="{{ url('/user/two-factor-authentication') }}">

                            @csrf

                            <button class="btn btn-action btn-enable">

                                <i class="bi bi-shield-lock-fill"></i>

                                Activer le MFA

                            </button>

                        </form>

                    @else

                        <form method="POST"
                              action="{{ url('/user/two-factor-authentication') }}">

                            @csrf

                            @method('DELETE')

                            <button class="btn btn-action btn-disable">

                                <i class="bi bi-shield-x"></i>

                                Désactiver

                            </button>

                        </form>

                    @endif

                </div>

            </div>

        </div>

    </div>

    @if($enabled)

    <div class="card mb-4">

        <div class="card-header">

            <i class="bi bi-qr-code"></i>

            Configuration de Google Authenticator

        </div>

        <div class="card-body">

            <div class="row align-items-center">

                <div class="col-lg-4 text-center mb-4 mb-lg-0">

                    <div class="qr-box">

                        {!! auth()->user()->twoFactorQrCodeSvg() !!}

                    </div>

                    <small class="d-block mt-3" style="color:var(--text-muted);">

                        Scannez ce QR Code avec

                        <strong>

                            Google Authenticator

                        </strong>

                        ou

                        <strong>

                            Microsoft Authenticator

                        </strong>

                    </small>

                </div>

                <div class="col-lg-8">

                    @if(!$confirmed)

                    <div class="alert alert-warning">

                        <i class="bi bi-exclamation-triangle-fill"></i>

                        Après avoir scanné le QR Code, saisissez le code à 6 chiffres
                        généré par votre application.

                    </div>

                    <form method="POST"
                          action="{{ url('/user/confirmed-two-factor-authentication') }}">

                        @csrf

                        <div class="mb-3">

                            <label class="form-label">

                                Code de vérification

                            </label>

                            <input
                                type="text"
                                name="code"
                                maxlength="6"
                                class="form-control form-control-lg"
                                placeholder="000000">

                        </div>

                        <button class="btn btn-action btn-enable">

                            <i class="bi bi-check-circle-fill"></i>

                            Confirmer le MFA

                        </button>

                    </form>

                    @else

                    <div class="alert alert-success">

                        <i class="bi bi-check-circle-fill"></i>

                        Votre authentification à deux facteurs est entièrement configurée.

                    </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

    @endif

    @if($enabled && $confirmed)

    <div class="card mb-4">

        <div class="card-header">

            <i class="bi bi-key-fill"></i>

            Codes de récupération

        </div>

        <div class="card-body">

            <div class="alert alert-info">

                <i class="bi bi-info-circle-fill"></i>

                Conservez ces codes dans un endroit sûr. Ils vous permettront
                d'accéder à votre compte si vous perdez votre téléphone.

            </div>

            <div class="row">

                @foreach(json_decode(decrypt(auth()->user()->two_factor_recovery_codes), true) as $code)

                    <div class="col-md-6 mb-3">

                        <div class="recovery-code">

                            <code>

                                {{ $code }}

                            </code>

                            <button
                                class="btn-copy"
                                onclick="navigator.clipboard.writeText('{{ $code }}')">

                                <i class="bi bi-clipboard"></i>

                            </button>

                        </div>

                    </div>

                @endforeach

            </div>

            <hr style="border-color:var(--line);">

            <form method="POST"
                  action="{{ url('/user/two-factor-recovery-codes') }}">

                @csrf

                <button class="btn btn-action btn-regenerate">

                    <i class="bi bi-arrow-repeat"></i>

                    Générer de nouveaux codes

                </button>

            </form>

        </div>

    </div>

    @endif

    <div class="card mb-4">

        <div class="card-header">

            <i class="bi bi-info-circle-fill"></i>

            Conseils de sécurité

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <div class="info-box h-100">

                        <h5>

                            <i class="bi bi-phone" style="color:var(--emerald);"></i>

                            Application recommandée

                        </h5>

                        <p>

                            Utilisez une application telle que
                            <strong>Google Authenticator</strong>,
                            <strong>Microsoft Authenticator</strong>,
                            <strong>Authy</strong> ou toute autre application
                            compatible TOTP.

                        </p>

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <div class="info-box h-100">

                        <h5>

                            <i class="bi bi-key-fill" style="color:var(--gold);"></i>

                            Codes de récupération

                        </h5>

                        <p>

                            Téléchargez ou imprimez vos codes de récupération.
                            Ils permettent de retrouver l'accès à votre compte
                            en cas de perte de votre téléphone.

                        </p>

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <div class="info-box h-100">

                        <h5>

                            <i class="bi bi-shield-lock-fill" style="color:var(--clay);"></i>

                            Protection renforcée

                        </h5>

                        <p>

                            Le MFA réduit fortement les risques d'accès non autorisé,
                            même si votre mot de passe est compromis.

                        </p>

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <div class="info-box h-100">

                        <h5>

                            <i class="bi bi-exclamation-triangle-fill" style="color:#8A6A14;"></i>

                            Important

                        </h5>

                        <p>

                            Ne partagez jamais votre QR Code ni vos codes
                            de récupération avec une autre personne.

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="card mb-4">

        <div class="card-header">

            <i class="bi bi-clock-history"></i>

            Journal de sécurité

        </div>

        <div class="card-body">

            <div class="row text-center">

                <div class="col-md-4 mb-3 mb-md-0">

                    <div class="journal-box">

                        <i class="bi bi-shield-check fs-1" style="color:var(--emerald);"></i>

                        <h5>

                            État du MFA

                        </h5>

                        @if($enabled)

                            <span class="badge bg-success fs-6">

                                Activé

                            </span>

                        @else

                            <span class="badge bg-danger fs-6">

                                Désactivé

                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-4 mb-3 mb-md-0">

                    <div class="journal-box">

                        <i class="bi bi-person-check fs-1" style="color:var(--gold);"></i>

                        <h5>

                            Utilisateur

                        </h5>

                        <strong style="color:var(--text);">

                            {{ auth()->user()->name }}

                        </strong>

                        <br>

                        <small style="color:var(--text-muted);">

                            {{ auth()->user()->email }}

                        </small>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="journal-box">

                        <i class="bi bi-calendar-check fs-1" style="color:var(--clay);"></i>

                        <h5>

                            Dernière connexion

                        </h5>

                        @if(auth()->user()->last_login_at)

                            <strong style="color:var(--text);">

                                {{ auth()->user()->last_login_at->format('d/m/Y') }}

                            </strong>

                            <br>

                            <small style="color:var(--text-muted);">

                                {{ auth()->user()->last_login_at->format('H:i') }}

                            </small>

                        @else

                            <span style="color:var(--text-muted);">

                                Inconnue

                            </span>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection