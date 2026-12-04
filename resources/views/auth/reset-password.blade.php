@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="text-center mb-4">

                <i class="bi bi-shield-lock-fill text-primary" style="font-size:65px;"></i>

                <h2 class="fw-bold mt-3">
                    Réinitialiser le mot de passe
                </h2>

                <p class="text-muted">
                    Choisissez votre nouveau mot de passe
                </p>

            </div>

            <div class="card shadow border-0 rounded-4">

                <div class="card-body p-4">

                    <form method="POST" action="{{ route('password.store') }}">

                        @csrf

                        <input type="hidden" name="token" value="{{ $request->route('token') }}">

                        <div class="mb-3">

                            <label class="form-label">

                                Email

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-envelope"></i>

                                </span>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    value="{{ old('email', $request->email) }}"
                                    required
                                    autofocus
                                    autocomplete="username">

                            </div>

                            @error('email')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

                        <div class="mb-3">

                            <label class="form-label">

                                Nouveau mot de passe

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-lock"></i>

                                </span>

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    required
                                    autocomplete="new-password">

                            </div>

                            @error('password')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

                        <div class="mb-3">

                            <label class="form-label">

                                Confirmer le mot de passe

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-lock-fill"></i>

                                </span>

                                <input
                                    type="password"
                                    name="password_confirmation"
                                    class="form-control"
                                    required
                                    autocomplete="new-password">

                            </div>

                            @error('password_confirmation')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-check-circle"></i>

                            Réinitialiser le mot de passe

                        </button>

                    </form>

                </div>

            </div>

            <div class="text-center mt-4 text-muted">

                © {{ date('Y') }} CRM Immobilier

            </div>

        </div>

    </div>

</div>

@endsection