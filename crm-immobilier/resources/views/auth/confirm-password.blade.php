@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="text-center mb-4">

                <i class="bi bi-shield-lock-fill text-primary" style="font-size:65px;"></i>

                <h2 class="fw-bold mt-3">
                    Zone sécurisée
                </h2>

                <p class="text-muted">
                    Ceci est une zone sécurisée de l'application. Veuillez confirmer votre mot de passe avant de continuer.
                </p>

            </div>

            <div class="card shadow border-0 rounded-4">

                <div class="card-body p-4">

                    <form method="POST" action="{{ route('password.confirm') }}">

                        @csrf

                        <div class="mb-3">

                            <label class="form-label">

                                Mot de passe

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
                                    autocomplete="current-password">

                            </div>

                            @error('password')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-check-circle"></i>
                            Confirmer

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