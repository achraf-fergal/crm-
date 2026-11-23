@extends('layouts.admin-pro')

@section('page-eyebrow', 'Intégration')
@section('page-title', 'Mock Maquette')

@section('content')
<style>
    .maquette-mock-page {
        --mock-ink: #1c2420;
        --mock-muted: #6b756e;
        --mock-line: #e4e4de;
        color: var(--mock-ink);
    }

    .maquette-mock-page .mock-card {
        background: #fff;
        border: 1px solid var(--mock-line);
        border-radius: 14px;
        padding: 22px;
        margin-bottom: 18px;
    }

    .maquette-mock-page .json-panel {
        background: #17211d;
        border-radius: 10px;
        color: #e8f0eb;
        margin: 0;
        max-height: 460px;
        overflow: auto;
        padding: 18px;
    }

    .maquette-mock-page .json-panel code {
        color: inherit;
        white-space: pre;
    }
</style>

<div class="container-fluid maquette-mock-page">
    <div class="mock-card">
        <p class="text-muted mb-3">
            Cette page lit les données actuelles du CRM à partir du CodeBien. Rechargez le même code après une modification du statut pour vérifier la réponse.
        </p>

        <form method="GET" action="{{ route('maquette-mock.index') }}" class="row g-3 align-items-end">
            <div class="col-md-7">
                <label for="code_bien" class="form-label fw-semibold">CodeBien</label>
                <input
                    id="code_bien"
                    name="code_bien"
                    type="text"
                    class="form-control @error('code_bien') is-invalid @enderror"
                    value="{{ old('code_bien', $codeBien) }}"
                    maxlength="50"
                    required
                    autocomplete="off"
                    placeholder="Saisir le CodeBien réel">
                @error('code_bien')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i> Charger le bien
                </button>
            </div>
            @if($codeBien)
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </button>
                </div>
            @endif
        </form>
    </div>

    @if($errorMessage)
        <div class="alert alert-danger" role="alert">{{ $errorMessage }}</div>
    @endif

    @if($responsePayload)
        <section class="mock-card" aria-labelledby="maquette-result-title">
            <h2 id="maquette-result-title" class="h5 mb-3">Données CRM en direct</h2>
            <dl class="row mb-4">
                <dt class="col-sm-3">CodeBien</dt>
                <dd class="col-sm-9">{{ $responsePayload['data']['CodeBien'] }}</dd>

                <dt class="col-sm-3">Statut actuel</dt>
                <dd class="col-sm-9">
                    @if($responsePayload['data']['status'])
                        <span
                            class="badge"
                            @if($responsePayload['data']['status']['color'])
                                style="background-color: {{ $responsePayload['data']['status']['color'] }}; color: #fff;"
                            @endif>
                            {{ $responsePayload['data']['status']['code'] }} — {{ $responsePayload['data']['status']['name'] }}
                        </span>
                    @else
                        <span class="badge bg-secondary">Statut non renseigné</span>
                    @endif
                </dd>

                <dt class="col-sm-3">Mis à jour</dt>
                <dd class="col-sm-9">{{ $responsePayload['data']['updated_at'] ?? '—' }}</dd>
            </dl>

            <h3 class="h6 mb-2">Réponse JSON complète</h3>
            <pre class="json-panel"><code>{{ $responseJson }}</code></pre>
        </section>
    @endif
</div>
@endsection
