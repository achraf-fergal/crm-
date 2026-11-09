@extends('layouts.guest')

@section('content')

<div class="container">

    <div class="row justify-content-center align-items-center vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="text-center mb-4">

                <i class="bi bi-envelope-check-fill text-primary" style="font-size:65px;"></i>

                <h2 class="fw-bold mt-3">
                    Vérifiez votre email
                </h2>

            </div>

            <div class="card shadow border-0 rounded-4">

                <div class="card-body p-4">

                    <p class="text-muted">
                        Merci de votre inscription ! Avant de commencer, pourriez-vous vérifier votre adresse email en cliquant sur le lien que nous venons de vous envoyer ? Si vous n'avez pas reçu l'email, nous vous en enverrons un autre avec plaisir.
                    </p>

                    @if (session('status') == 'verification-link-sent')

                        <div class="alert alert-success">

                            Un nouveau lien de vérification a été envoyé à l'adresse email que vous avez fournie lors de l'inscription.

                        </div>

                    @endif

                    <div class="d-flex align-items-center justify-content-between mt-4">

                        <form method="POST" action="{{ route('verification.send') }}">

                            @csrf

                            <button class="btn btn-primary">

                                <i class="bi bi-arrow-repeat"></i>
                                Renvoyer l'email

                            </button>

                        </form>

                        <form method="POST" action="{{ route('logout') }}">

                            @csrf

                            <button type="submit" class="btn btn-link text-decoration-underline text-muted">

                                Se déconnecter

                            </button>

                        </form>

                    </div>

                </div>

            </div>

            <div class="text-center mt-4 text-muted">

                © {{ date('Y') }} CRM Immobilier

            </div>

        </div>

    </div>

</div>

@endsection