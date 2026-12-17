@extends('public.layouts.app')

@section('title', 'Accueil | ' . (setting('site_name') ?: config('app.name', 'Portail immobilier')))

@php
$searchPropertyTypes = \App\Models\PropertyType::where('status', true)->orderBy('name')->pluck('name');
$searchCities = \App\Models\Project::published()
    ->whereNotNull('city')
    ->distinct()
    ->orderBy('city')
    ->pluck('city');
@endphp

@section('content')

{{-- Hero --}}
<section class="hero-section">
    <div class="container pb-5">
        <div class="row">
            <div class="col-lg-8">
                <p class="hero-subtitle mb-3">{{ setting('site_name') ?: config('app.name') }}</p>
                <h1 class="hero-title">Trouvez l'adresse qui vous ressemble</h1>
                <p class="hero-lead">
                    Des projets résidentiels d'exception et des biens sélectionnés avec soin pour concrétiser votre projet immobilier en toute sérénité.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-5">
                    <a href="{{ route('public.properties.index') }}" class="btn btn-gold">
                        <i class="ri-search-line"></i>Explorer les biens
                    </a>
                    <a href="{{ route('public.projects.index') }}" class="btn btn-outline-gold">
                        <i class="ri-building-line"></i>Nos projets
                    </a>
                </div>
            </div>
        </div>

        {{-- Floating search bar --}}
        <div class="row">
            <div class="col-lg-10 col-xl-8">
                <form action="{{ route('public.properties.index') }}" method="GET" class="search-bar">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Type de bien</label>
                            <select name="type" class="form-select">
                                <option value="">Tous les types</option>
                                @foreach($searchPropertyTypes as $typeName)
                                    <option value="{{ $typeName }}">{{ $typeName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small mb-1">Ville</label>
                            <select name="city" class="form-select">
                                <option value="">Toutes les villes</option>
                                @foreach($searchCities as $city)
                                    <option value="{{ $city }}">{{ ucfirst($city) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-navy w-100">
                                <i class="ri-search-line"></i>Rechercher
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

{{-- Featured properties --}}
<section class="section-spacer" style="padding-top:7rem;">
    <div class="container">
        <div class="section-header d-flex justify-content-between align-items-end">
            <div>
                <p class="section-label mb-1">Sélection premium</p>
                <h2 class="section-title">Biens à la une</h2>
                <p class="section-lead mb-0">Les opportunités les plus remarquables de notre portefeuille.</p>
            </div>
            <a href="{{ route('public.properties.index') }}" class="btn btn-outline-navy d-none d-md-inline-flex">
                Voir tout<i class="ri-arrow-right-line ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            @forelse($featuredProperties as $property)
                <div class="col-md-6 col-lg-4">
                    <article class="card-premium">
                        <a href="{{ route('public.properties.show', ['reference' => $property->reference, 'project' => $property->phase?->project?->reference]) }}" class="text-decoration-none">
                            <div class="card-image">
                                @if($property->coverImage)
                                    <img src="{{ $property->coverImage->url }}" alt="{{ $property->title }}">
                                @else
                                    <div class="card-image-placeholder">
                                        <i class="ri-home-5-line"></i>
                                    </div>
                                @endif
                                <span class="card-badge">{{ $property->propertyType?->name ?? 'Bien' }}</span>
                                @if($property->is_featured)
                                    <span class="card-badge gold" style="left:auto; right:1rem;">À la une</span>
                                @endif
                            </div>
                        </a>
                        <div class="card-body">
                            <p class="card-meta">
                                <i class="ri-map-pin-line"></i>
                                {{ $property->phase?->project?->city ?? 'Ville non précisée' }}
                            </p>
                            <h3 class="card-title">
                                <a href="{{ route('public.properties.show', ['reference' => $property->reference, 'project' => $property->phase?->project?->reference]) }}" class="text-decoration-none text-navy stretched-link">{{ $property->title }}</a>
                            </h3>
                            <p class="card-text">{{ Str::limit($property->description, 90) ?? 'Bien d\'exception dans un environnement soigné.' }}</p>
                            <div class="card-price">
                                {{ number_format($property->price, 0, ',', ' ') }} DH
                                <small>Réf. {{ $property->reference }}</small>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-state">
                        <i class="ri-home-5-line"></i>
                        <p class="mb-0">Aucun bien mis en avant pour le moment.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-md-none text-center mt-4">
            <a href="{{ route('public.properties.index') }}" class="btn btn-outline-navy">Voir tous les biens</a>
        </div>
    </div>
</section>

{{-- Featured projects --}}
<section class="section-spacer bg-white">
    <div class="container">
        <div class="section-header d-flex justify-content-between align-items-end">
            <div>
                <p class="section-label mb-1">Programmes neufs</p>
                <h2 class="section-title">Projets à la une</h2>
                <p class="section-lead mb-0">Des résidences pensées pour votre confort et votre avenir.</p>
            </div>
            <a href="{{ route('public.projects.index') }}" class="btn btn-outline-navy d-none d-md-inline-flex">
                Voir tout<i class="ri-arrow-right-line ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            @forelse($featuredProjects as $project)
                <div class="col-md-6 col-lg-4">
                    <article class="card-premium">
                        <a href="{{ route('public.projects.show', $project->reference) }}" class="text-decoration-none">
                            <div class="card-image">
                                @if($project->coverImage)
                                    <img src="{{ $project->coverImage->url }}" alt="{{ $project->label }}">
                                @else
                                    <div class="card-image-placeholder">
                                        <i class="ri-building-3-line"></i>
                                    </div>
                                @endif
                                <span class="card-badge">Projet</span>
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
                            <p class="card-text">{{ Str::limit($project->description, 90) ?? 'Un programme immobilier dans un cadre privilégié.' }}</p>
                            <div class="card-price">
                                {{ $project->phases->count() }} tranche{{ $project->phases->count() > 1 ? 's' : '' }}
                                <small>Réf. {{ $project->reference }}</small>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-state">
                        <i class="ri-building-3-line"></i>
                        <p class="mb-0">Aucun projet mis en avant pour le moment.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-md-none text-center mt-4">
            <a href="{{ route('public.projects.index') }}" class="btn btn-outline-navy">Voir tous les projets</a>
        </div>
    </div>
</section>

{{-- Agency & stats --}}
<section class="section-spacer agency-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <p class="section-label mb-1">{{ setting('site_name') ?: config('app.name') }}</p>
                <h2 class="section-title">Un accompagnement d'excellence pour votre projet</h2>
                <div class="gold-line"></div>
                <p class="text-muted-custom mb-4">
                    Forts de plusieurs années d'expérience, nous vous guidons dans la recherche, la visite et la concrétisation de votre projet immobilier. Notre équipe sélectionne pour vous les meilleures opportunités et vous accompagne jusqu'à la signature.
                </p>
                <a href="#contact" class="btn btn-gold">
                    <i class="ri-phone-line"></i>Nous contacter
                </a>
            </div>
            <div class="col-lg-7">
                <div class="row g-4">
                    <div class="col-6 col-lg-6">
                        <div class="stat-item">
                            <div class="stat-number">{{ number_format($stats['properties'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="stat-label">Biens disponibles</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-6">
                        <div class="stat-item">
                            <div class="stat-number">{{ number_format($stats['projects'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="stat-label">Projets publiés</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-6">
                        <div class="stat-item">
                            <div class="stat-number">{{ number_format($stats['clients'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="stat-label">Clients accompagnés</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-6">
                        <div class="stat-item">
                            <div class="stat-number">+10</div>
                            <div class="stat-label">Années d'expérience</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Testimonials --}}
<section class="section-spacer">
    <div class="container">
        <div class="section-header text-center">
            <p class="section-label mb-1">Témoignages</p>
            <h2 class="section-title">Ils nous ont fait confiance</h2>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote">« Un accompagnement professionnel et humain du début à la fin. Je recommande vivement. »</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:var(--ivory);color:var(--navy);font-weight:600;">AL</div>
                        <div>
                            <div class="fw-semibold text-navy">Aïcha L.</div>
                            <div class="small text-muted-custom">Acheteuse, Casablanca</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote">« L'équipe a su trouver exactement le type de bien que nous recherchions pour notre investissement. »</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:var(--ivory);color:var(--navy);font-weight:600;">MB</div>
                        <div>
                            <div class="fw-semibold text-navy">Mohamed B.</div>
                            <div class="small text-muted-custom">Investisseur, Rabat</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="quote">« Réactivité, expertise et excellente connaissance du marché. Une agence que l'on peut recommander. »</div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:var(--ivory);color:var(--navy);font-weight:600;">SF</div>
                        <div>
                            <div class="fw-semibold text-navy">Samira F.</div>
                            <div class="small text-muted-custom">Propriétaire, Tanger</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Contact --}}
<section class="section-spacer contact-section" id="contact">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="text-center mb-5">
                    <p class="section-label mb-1" style="color:var(--gold-light);">Contact</p>
                    <h2 class="section-title" style="color:var(--white);">Envoyez-nous votre demande</h2>
                    <p class="mx-auto" style="max-width:600px; color:rgba(255,255,255,0.7);">
                        Besoin d'informations, d'une visite ou d'un conseil personnalisé ? Notre équipe vous répond dans les meilleurs délais.
                    </p>

                    <div class="d-flex flex-wrap justify-content-center gap-4 mt-4" style="color:rgba(255,255,255,0.85); font-size:0.9rem;">
                        @if(setting('site_phone'))
                            <a href="tel:{{ setting('site_phone') }}" class="text-decoration-none" style="color:inherit;">
                                <i class="ri-phone-line me-1" style="color:var(--gold);"></i>{{ setting('site_phone') }}
                            </a>
                        @endif
                        @if(setting('site_email'))
                            <a href="mailto:{{ setting('site_email') }}" class="text-decoration-none" style="color:inherit;">
                                <i class="ri-mail-line me-1" style="color:var(--gold);"></i>{{ setting('site_email') }}
                            </a>
                        @endif
                        @if(setting('site_address'))
                            <span>
                                <i class="ri-map-pin-line me-1" style="color:var(--gold);"></i>{{ setting('site_address') }}
                            </span>
                        @endif
                    </div>
                </div>

                <form action="{{ route('public.contact.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="inquiry_type" value="contact">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" required>
                            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" required>
                            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Téléphone *</label>
                            <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 text-center mt-4">
                            <button type="submit" class="btn btn-gold btn-lg">
                                <i class="ri-send-plane-line"></i>Envoyer ma demande
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@endsection
