@extends('public.layouts.app')

@section('title', 'Nos biens | ' . config('app.name', 'Portail immobilier'))

@section('content')

{{-- Hero --}}
<section class="detail-hero" style="background-image:url('https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1920&q=80'); min-height:45vh;">
    <div class="container py-5">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <p class="section-label mb-2" style="color:var(--gold-light);">Nos biens</p>
                <h1>Nos biens immobiliers</h1>
                <p class="lead mt-3 mb-0" style="color:rgba(255,255,255,0.8);">
                    Appartements, villas, locaux et autres biens disponibles dans nos projets sélectionnés.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Filters --}}
<section class="py-4 bg-white border-bottom" style="border-color:var(--border) !important;">
    <div class="container">
        <form action="{{ route('public.properties.index') }}" method="GET" class="search-bar" style="margin:0; box-shadow:var(--shadow-sm);">
            <div class="row g-2">
                <div class="col-md-6 col-lg-4">
                    <label class="form-label text-muted-custom small mb-1">Recherche</label>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Référence, titre, description...">
                </div>
                <div class="col-md-6 col-lg-4">
                    <label class="form-label text-muted-custom small mb-1">Projet</label>
                    <select name="project" class="form-select" id="filter-project">
                        <option value="">Tous les projets</option>
                        @foreach($projects as $id => $label)
                            <option value="{{ $id }}" {{ request('project') == $id ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-lg-4">
                    <label class="form-label text-muted-custom small mb-1">Tranche</label>
                    <select name="phase" class="form-select" id="filter-phase">
                        <option value="">Toutes les tranches</option>
                        @foreach($phases as $id => $name)
                            <option value="{{ $id }}" {{ request('phase') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Type de bien</label>
                    <select name="type" class="form-select">
                        <option value="">Tous les types</option>
                        @foreach($propertyTypes as $id => $name)
                            <option value="{{ $id }}" {{ request('type') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Statut</label>
                    <select name="status" class="form-select">
                        <option value="">Disponible</option>
                        @foreach($propertyStatuses as $id => $name)
                            <option value="{{ $id }}" {{ request('status') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Ville</label>
                    <select name="city" class="form-select">
                        <option value="">Toutes les villes</option>
                        @foreach($cities as $city)
                            <option value="{{ $city }}" {{ request('city') == $city ? 'selected' : '' }}>{{ ucfirst($city) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Trier par</label>
                    <select name="sort" class="form-select">
                        <option value="featured" {{ request('sort', 'featured') == 'featured' ? 'selected' : '' }}>Mise en avant</option>
                        <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Prix croissant</option>
                        <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Prix décroissant</option>
                        <option value="surface_asc" {{ request('sort') == 'surface_asc' ? 'selected' : '' }}>Surface croissante</option>
                        <option value="surface_desc" {{ request('sort') == 'surface_desc' ? 'selected' : '' }}>Surface décroissante</option>
                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>Plus récent</option>
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Prix min (DH)</label>
                    <input type="number" name="price_min" class="form-control" value="{{ request('price_min') }}" placeholder="0">
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Prix max (DH)</label>
                    <input type="number" name="price_max" class="form-control" value="{{ request('price_max') }}" placeholder="Max">
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Surface min (m²)</label>
                    <input type="number" name="surface_min" class="form-control" value="{{ request('surface_min') }}" placeholder="0">
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label text-muted-custom small mb-1">Surface max (m²)</label>
                    <input type="number" name="surface_max" class="form-control" value="{{ request('surface_max') }}" placeholder="Max">
                </div>
                <div class="col-md-6 col-lg-3">
                    <button type="submit" class="btn btn-navy w-100">
                        <i class="ri-search-line"></i>Filtrer les biens
                    </button>
                </div>
                <div class="col-md-6 col-lg-3">
                    <a href="{{ route('public.properties.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="ri-close-line"></i>Réinitialiser
                    </a>
                </div>
            </div>
        </form>
    </div>
</section>

{{-- Properties grid --}}
<section class="section-spacer bg-ivory">
    <div class="container">
        <div class="row g-4">
            @forelse($properties as $property)
                <div class="col-md-6 col-lg-4">
                    <article class="card-premium">
                        <a href="{{ route('public.properties.show', array_filter(['reference' => $property->reference, 'connection' => $property->maquetteApiConnection?->public_id, 'project' => $property->maquetteApiConnection ? null : $property->phase?->project?->reference])) }}" class="text-decoration-none">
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
                                <a href="{{ route('public.properties.show', array_filter(['reference' => $property->reference, 'connection' => $property->maquetteApiConnection?->public_id, 'project' => $property->maquetteApiConnection ? null : $property->phase?->project?->reference])) }}" class="text-decoration-none text-navy">{{ $property->title }}</a>
                            </h3>
                            <div class="d-flex flex-wrap gap-3 mb-3 small text-muted-custom">
                                @if($property->surface)
                                    <span><i class="ri-ruler-line me-1"></i>{{ number_format($property->surface, 0, ',', ' ') }} m²</span>
                                @endif
                                @if($property->phase)
                                    <span><i class="ri-stack-line me-1"></i>{{ $property->phase->name }}</span>
                                @endif
                                <span><i class="ri-checkbox-circle-line me-1"></i>{{ $property->propertyStatus?->name ?? 'Disponible' }}</span>
                            </div>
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
                        <p class="mb-0">Aucun bien disponible pour le moment.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if($properties->hasPages())
            <div class="d-flex justify-content-center mt-5">
                {{ $properties->links() }}
            </div>
        @endif
    </div>
</section>

@endsection
