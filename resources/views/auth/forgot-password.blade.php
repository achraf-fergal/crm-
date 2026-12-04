@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="text-center mb-4">

                <i class="bi bi-key-fill text-primary" style="font-size:65px;"></i>

                <h2 class="fw-bold mt-3">
                    Mot de passe oublié
                </h2>

                <p class="text-muted">
                    Indiquez votre email pour recevoir un lien de réinitialisation
                </p>

            </div>

            <div class="card shadow border-0 rounded-4">

                <div class="card-body p-4">

                    @if(session('status'))

                        <div class="alert alert-success">

                            {{ session('status') }}

                        </div>

                    @endif

                    <form method="POST" action="{{ route('password.email') }}">

                        @csrf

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

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-send"></i>

                            Envoyer le lien de réinitialisation

                        </button>

                        <div class="text-center mt-3">

                            <a href="{{ route('login') }}" class="text-decoration-none">

                                <i class="bi bi-arrow-left"></i>
                                Retour à la connexion

                            </a>

                        </div>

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