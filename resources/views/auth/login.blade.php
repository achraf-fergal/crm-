@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="text-center mb-4">

                <i class="bi bi-buildings-fill text-primary" style="font-size:65px;"></i>

                <h2 class="fw-bold mt-3">
                    CRM Immobilier
                </h2>

                <p class="text-muted">
                    Connectez-vous à votre espace
                </p>

            </div>

            <div class="card shadow border-0 rounded-4">

                <div class="card-body p-4">

                    @if(session('status'))

                        <div class="alert alert-success">

                            {{ session('status') }}

                        </div>

                    @endif

                    <form method="POST" action="{{ route('login') }}">

                        @csrf

                        @php
                            $intendedUrl = session('url.intended') ?: request('return_to');
                        @endphp
                        @if($intendedUrl)
                            <input type="hidden" name="return_to" value="{{ $intendedUrl }}">
                        @endif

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
                                    value="{{ old('email') }}"
                                    required
                                    autofocus>

                            </div>

                            @error('email')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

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
                                    required>

                            </div>

                            @error('password')

                                <small class="text-danger">

                                    {{ $message }}

                                </small>

                            @enderror

                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="remember"
                                    id="remember">

                                <label class="form-check-label" for="remember">

                                    Se souvenir

                                </label>

                            </div>

                            @if(Route::has('password.request'))

                                <a href="{{ route('password.request') }}"
                                   class="text-decoration-none">

                                    Mot de passe oublié ?

                                </a>

                            @endif

                        </div>

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-box-arrow-in-right"></i>

                            Se connecter

                        </button>

                    </form>

                </div>

            </div>

            <div class="text-center mt-3">
                <span class="text-muted">Pas encore de compte ?</span>
                <a href="{{ route('register') }}" class="text-decoration-none">Créer un compte client</a>
            </div>

            <div class="text-center mt-4 text-muted">

                © {{ date('Y') }} CRM Immobilier

            </div>

        </div>

    </div>

</div>

@endsection
