
@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration')
@section('page-title', 'Maquette API')

@section('content')

<div class="container-fluid px-0">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <div class="d-flex align-items-center gap-2">
                <i class="ri-box-3-line fs-4"></i>

                <div>
                    <h5 class="mb-0">Configuration Maquette API</h5>

                    <small class="text-muted">
                        Gestion de la connexion avec le fournisseur de maquette.
                    </small>
                </div>
            </div>
        </div>

        <div class="card-body p-4">

            <form
                method="POST"
                action="{{ route('maquette-api.update') }}"
            >

                @csrf
                @method('PUT')

                <div class="mb-4">

                    <label for="base_url" class="form-label fw-semibold">
                        API Base URL
                    </label>

                    <input
                        type="url"
                        name="base_url"
                        id="base_url"
                        class="form-control @error('base_url') is-invalid @enderror"
                        value="{{ old('base_url', $baseUrl) }}"
                        placeholder="https://provider.com/api"
                        required
                        maxlength="500"
                    >

                    @error('base_url')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted d-block mt-2">
                        Adresse utilisée par Laravel pour récupérer les
                        informations des appartements.
                    </small>

                </div>

                @can('settings.edit')

                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line me-1"></i>
                        Enregistrer les modifications
                    </button>

                @endcan

            </form>

        </div>

    </div>

    <div class="alert alert-info mt-4">
        <i class="ri-information-line me-1"></i>

        La modification de cette URL affecte les prochaines requêtes
        de récupération des appartements depuis la Maquette.
    </div>

</div>

@endsection
