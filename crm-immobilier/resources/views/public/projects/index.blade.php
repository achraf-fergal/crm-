@extends('public.layouts.app')

@section('title', 'Nos projets | ' . config('app.name', 'Portail immobilier'))

@section('content')

{{-- Hero --}}
<section class="detail-hero" style="background-image:url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1920&q=80'); min-height:45vh;">
    <div class="container py-5">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <p class="section-label mb-2" style="color:var(--gold-light);">Nos programmes</p>
                <h1>Nos projets immobiliers</h1>
                <p class="lead mt-3 mb-0" style="color:rgba(255,255,255,0.8);">
                    Résidences et programmes neufs sélectionnés pour votre résidence principale ou votre investissement.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Projects grid --}}
<section class="section-spacer bg-ivory">
    <div class="container">
        <div class="row g-4">
            @forelse($projects as $project)
                <div class="col-md-6 col-lg-4">
                    <article class="card-premium">
                        <a href="{{ route('public.projects.show', $project->reference) }}" class="text-decoration-none">
                            <div class="card-image">
                                @if($project->coverImage)
                                    <img src="{{ $project->coverImage->url }}" alt="{{ $project->label }}" class="w-100 h-100" style="object-fit:cover;">
                                @else
                                    <div class="card-image-placeholder">
                                        <i class="ri-building-3-line"></i>
                                    </div>
                                @endif
                                <span class="card-badge">Projet</span>
                                @if($project->is_featured)
                                    <span class="card-badge gold" style="left:auto; right:1rem;">À la une</span>
                                @endif
                            </div>
                        </a>
                        <div class="card-body">
                            <p class="card-meta">
                                <i class="ri-map-pin-line"></i>
                                {{ $project->city ?? 'Ville non précisée' }}
                            </p>
                            <h3 class="card-title">
                                <a href="{{ route('public.projects.show', $project->reference) }}" class="text-decoration-none text-navy">{{ $project->label }}</a>
                            </h3>
                            @if($project->address)
                                <p class="small text-muted-custom mb-2 text-truncate">{{ $project->address }}</p>
                            @endif
                            <p class="card-text">{{ Str::limit($project->description, 100) ?? 'Découvrez ce programme immobilier dans un cadre privilégié.' }}</p>
                            <div class="card-price">
                                {{ $project->phases->count() }} tranche{{ $project->phases->count() > 1 ? 's' : '' }} publiée{{ $project->phases->count() > 1 ? 's' : '' }}
                                <small>Réf. {{ $project->reference }}</small>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-state">
                        <i class="ri-building-3-line"></i>
                        <p class="mb-0">Aucun projet disponible pour le moment.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if($projects->hasPages())
            <div class="d-flex justify-content-center mt-5">
                {{ $projects->links() }}
            </div>
        @endif
    </div>
</section>

@endsection
