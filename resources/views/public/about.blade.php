@extends('public.layouts.app')

@section('title', 'À propos | ' . (setting('site_name') ?: config('app.name', 'Portail immobilier')))

@section('content')

{{-- Hero --}}
<section class="hero-section" style="min-height:55vh; max-height:500px; background:linear-gradient(180deg, rgba(11,31,51,0.35) 0%, rgba(11,31,51,0.75) 100%), url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1920&q=80') center/cover no-repeat;">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="hero-subtitle mb-2">Notre agence</div>
                <h1 class="hero-title">{{ setting('site_name') ?: 'Votre partenaire immobilier de confiance' }}</h1>
                <p class="hero-lead mb-0">{{ setting('site_description') ?: 'Engagement, expertise et exigence au service de vos projets.' }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Présentation / Description --}}
<section class="section-spacer bg-ivory">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <div class="detail-panel h-100">
                    <span class="badge mb-3" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">
                        À propos
                    </span>
                    <h2 class="panel-title">{{ setting('site_name') ?: config('app.name') }}</h2>
                    @if(setting('site_description'))
                        <p class="text-muted-custom">{!! nl2br(e(setting('site_description'))) !!}</p>
                    @else
                        <p class="text-muted-custom">
                            Depuis plusieurs années, nous accompagnons nos clients dans la réalisation de leurs projets immobiliers.
                            De la recherche du bien idéal à la signature finale, notre équipe met son expertise et son réseau
                            à votre disposition pour vous offrir une expérience fluide, transparente et sur mesure.
                        </p>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="detail-panel text-center h-100">
                            <div class="display-4 mb-2" style="font-family:var(--font-display); color:var(--gold);">+</div>
                            <h4 class="h5" style="font-family:var(--font-display); color:var(--navy);">Projets sélectionnés</h4>
                            <p class="text-muted-custom small mb-0">Des programmes immobiliers choisis avec exigence.</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-panel text-center h-100">
                            <div class="display-4 mb-2" style="font-family:var(--font-display); color:var(--gold);">+</div>
                            <h4 class="h5" style="font-family:var(--font-display); color:var(--navy);">Conseil personnalisé</h4>
                            <p class="text-muted-custom small mb-0">Un accompagnement dédié à chaque étape.</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-panel text-center h-100">
                            <div class="display-4 mb-2" style="font-family:var(--font-display); color:var(--gold);">+</div>
                            <h4 class="h5" style="font-family:var(--font-display); color:var(--navy);">Transparence</h4>
                            <p class="text-muted-custom small mb-0">Des informations claires et des processus lisibles.</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-panel text-center h-100">
                            <div class="display-4 mb-2" style="font-family:var(--font-display); color:var(--gold);">+</div>
                            <h4 class="h5" style="font-family:var(--font-display); color:var(--navy);">Disponibilité</h4>
                            <p class="text-muted-custom small mb-0">Une équipe à votre écoute pour vous répondre.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Mission --}}
@if(setting('site_mission'))
<section class="section-spacer bg-white-custom">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <span class="badge mb-3" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">Notre mission</span>
                <h2 class="panel-title mb-4">Ce qui nous anime au quotidien</h2>
                <p class="text-muted-custom lead" style="font-size:1.1rem; line-height:1.8;">{!! nl2br(e(setting('site_mission'))) !!}</p>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Histoire --}}
@if(setting('site_history'))
<section class="section-spacer bg-ivory">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="detail-panel h-100">
                    <span class="badge mb-3" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">Notre histoire</span>
                    <h2 class="panel-title">Une agence ancrée dans son territoire</h2>
                </div>
            </div>
            <div class="col-lg-7">
                <p class="text-muted-custom" style="font-size:1.05rem; line-height:1.8;">{!! nl2br(e(setting('site_history'))) !!}</p>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Équipe --}}
@if(setting('site_team'))
<section class="section-spacer bg-white-custom">
    <div class="container">
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8 text-center">
                <span class="badge mb-3" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">Notre équipe</span>
                <h2 class="panel-title">Les talents derrière votre projet</h2>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="detail-panel">
                    <p class="text-muted-custom mb-0" style="font-size:1.05rem; line-height:1.8;">{!! nl2br(e(setting('site_team'))) !!}</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Coordonnées --}}
<section class="section-spacer {{ setting('site_team') ? 'bg-ivory' : 'bg-white-custom' }}">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8 mx-auto text-center mb-4">
                <h2 class="panel-title">Nos coordonnées</h2>
                <p class="text-muted-custom">N'hésitez pas à nous contacter pour toute demande d'information.</p>
            </div>
        </div>
        <div class="row g-4">
            @if(setting('site_address'))
                <div class="col-md-4">
                    <div class="detail-panel text-center h-100">
                        <i class="ri-map-pin-line fs-1 mb-3" style="color:var(--gold);"></i>
                        <h4 class="h6" style="font-family:var(--font-display); color:var(--navy);">Adresse</h4>
                        <p class="text-muted-custom mb-0">{{ setting('site_address') }}</p>
                    </div>
                </div>
            @endif
            @if(setting('site_phone'))
                <div class="col-md-4">
                    <div class="detail-panel text-center h-100">
                        <i class="ri-phone-line fs-1 mb-3" style="color:var(--gold);"></i>
                        <h4 class="h6" style="font-family:var(--font-display); color:var(--navy);">Téléphone</h4>
                        <p class="text-muted-custom mb-0">
                            <a href="tel:{{ setting('site_phone') }}" class="text-decoration-none" style="color:var(--text-muted);">{{ setting('site_phone') }}</a>
                        </p>
                    </div>
                </div>
            @endif
            @if(setting('site_email'))
                <div class="col-md-4">
                    <div class="detail-panel text-center h-100">
                        <i class="ri-mail-line fs-1 mb-3" style="color:var(--gold);"></i>
                        <h4 class="h6" style="font-family:var(--font-display); color:var(--navy);">Email</h4>
                        <p class="text-muted-custom mb-0">
                            <a href="mailto:{{ setting('site_email') }}" class="text-decoration-none" style="color:var(--text-muted);">{{ setting('site_email') }}</a>
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Projets à la une --}}
@if($featuredProjects->count())
<section class="section-spacer bg-navy" style="color:var(--white);">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="panel-title mb-1" style="color:var(--white);">Nos projets à la une</h2>
                <p class="mb-0" style="color:var(--gold-light);">Découvrez une sélection de programmes immobiliers d'exception.</p>
            </div>
            <a href="{{ route('public.projects.index') }}" class="btn btn-outline-gold d-none d-md-inline-flex">
                Voir tous les projets<i class="ri-arrow-right-line ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            @foreach($featuredProjects as $project)
                <div class="col-md-6 col-lg-4">
                    <div class="project-card h-100">
                        <a href="{{ route('public.projects.show', $project->reference) }}" class="text-decoration-none">
                            <div class="project-image" style="background-image:url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=800&q=80');">
                                <span class="project-badge">Projet</span>
                            </div>
                            <div class="project-body">
                                <h3 class="project-title">{{ $project->label }}</h3>
                                <p class="project-location"><i class="ri-map-pin-line"></i>{{ $project->city ?? 'Ville non précisée' }}</p>
                                <p class="project-description">{{ Str::limit($project->description, 120) }}</p>
                            </div>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 text-center d-md-none">
            <a href="{{ route('public.projects.index') }}" class="btn btn-outline-gold">Voir tous les projets</a>
        </div>
    </div>
</section>
@endif

{{-- CTA --}}
<section class="section-spacer {{ $featuredProjects->count() ? 'bg-ivory' : 'bg-navy' }}" style="{{ $featuredProjects->count() ? '' : 'color:var(--white);' }}">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2 class="mb-2" style="{{ $featuredProjects->count() ? 'color:var(--navy);' : 'color:var(--white);' }} font-family:var(--font-display);">Un projet immobilier ?</h2>
                <p class="mb-0" style="{{ $featuredProjects->count() ? 'color:var(--text-muted);' : 'color:var(--gold-light);' }}">Notre équipe vous accompagne dans la recherche de votre bien ou de votre investissement.</p>
            </div>
            <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                <a href="{{ route('public.home') }}#contact" class="btn {{ $featuredProjects->count() ? 'btn-navy' : 'btn-gold' }}">
                    <i class="ri-mail-line me-1"></i>Nous contacter
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
