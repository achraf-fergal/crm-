@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center">

        <div class="col-lg-5">

            <div class="card shadow border-0 mt-5">

                <div class="card-header bg-primary text-white text-center py-4">

                    <i class="bi bi-shield-lock-fill fs-1"></i>

                    <h3 class="mt-3 mb-0">
                        Authentification à deux facteurs
                    </h3>

                </div>

                <div class="card-body p-4">

                    <p class="text-center text-muted mb-4">
                        Ouvrez Google Authenticator puis saisissez le code à 6 chiffres.
                    </p>

                    @if ($errors->any())

                        <div class="alert alert-danger">

                            {{ $errors->first() }}

                        </div>

                    @endif

                    <form method="POST" action="{{ route('mfa.verify') }}">

                        @csrf

                        <div class="mb-4">

                            <label class="form-label">

                                Code Google Authenticator

                            </label>

                            <input
                                type="text"
                                name="code"
                                class="form-control form-control-lg text-center"
                                maxlength="6"
                                autofocus
                                autocomplete="one-time-code"
                                placeholder="000000">

                        </div>

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-check-circle"></i>

                            Vérifier

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection