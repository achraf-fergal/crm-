@extends('public.layouts.app')

@section('title', 'Bien introuvable | ' . (setting('site_name') ?: config('app.name', 'Portail immobilier')))

@section('content')
<section class="section-spacer bg-ivory">
    <div class="container py-5 text-center my-4">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 90px; height: 90px; background: rgba(197, 160, 89, 0.15); color: var(--gold, #C5A059);">
                        <i class="ri-home-4-line" style="font-size: 2.75rem;"></i>
                    </span>
                </div>
                <h1 class="h2 fw-bold text-navy mb-3">Bien ou page introuvable</h1>
                <p class="text-muted mb-4 lead fs-6">
                    @php
                        $msg = $exception?->getMessage();
                        $isInternal = empty($msg) || str_contains($msg, 'App\\') || str_contains($msg, 'No query results');
                    @endphp
                    {{ $isInternal ? "Le lien que vous avez suivi est incorrect ou le bien immobilier recherché n'est plus disponible actuellement." : $msg }}
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="{{ route('public.properties.index') }}" class="btn btn-navy px-4 py-2">
                        <i class="ri-search-line me-1"></i> Voir les biens disponibles
                    </a>
                    <a href="{{ route('public.home') }}" class="btn btn-outline-secondary px-4 py-2">
                        <i class="ri-arrow-left-line me-1"></i> Retour à l'accueil
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
