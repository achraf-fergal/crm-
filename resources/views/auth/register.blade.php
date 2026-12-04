@extends('layouts.guest')

@section('content')
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
        <div class="col-md-7 col-lg-5">
            <div class="text-center mb-4">
                <i class="bi bi-buildings-fill text-primary" style="font-size:58px;"></i>
                <h2 class="fw-bold mt-3">Créer votre compte</h2>
                <p class="text-muted mb-0">Inscrivez-vous pour accéder à votre espace client.</p>
            </div>

            <div class="card shadow border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="name" class="form-label">Nom complet</label>
                            <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Adresse e-mail</label>
                            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Téléphone <span class="text-muted">(facultatif)</span></label>
                            <input id="phone" name="phone" type="tel" class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone') }}" maxlength="20" autocomplete="tel">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password" required>
                            <div class="form-text">Choisissez un mot de passe conforme aux règles de sécurité du site.</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control"
                                   autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-person-plus me-1"></i> Créer mon compte
                        </button>
                    </form>
                </div>
            </div>

            <p class="text-center mt-4 text-muted">
                Vous avez déjà un compte ?
                <a href="{{ route('login') }}" class="text-decoration-none">Se connecter</a>
            </p>
        </div>
    </div>
</div>
@endsection
