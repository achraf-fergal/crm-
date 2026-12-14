@extends('layouts.guest')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-5">
            <div class="card shadow border-0 mt-5">
                <div class="card-header bg-primary text-white text-center py-4">
                    <h3 class="mb-0">Two-factor authentication</h3>
                </div>
                <div class="card-body p-4">
                    <p class="text-center text-muted mb-4">Enter your authentication code or a recovery code.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('two-factor.login.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="code">Authentication code</label>
                            <input id="code" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="recovery_code">Recovery code</label>
                            <input id="recovery_code" name="recovery_code" class="form-control" autocomplete="off">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Continue</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
