@extends('public.layouts.app')

@section('title', ($project->label ?? 'Projet') . ' | ' . config('app.name', 'Portail immobilier'))

@section('content')

{{-- Hero --}}
<section class="detail-hero" style="background-image:linear-gradient(180deg, rgba(11,31,51,0.3) 0%, rgba(11,31,51,0.85) 100%), url('{{ $project->coverImage?->url ?? 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1920&q=80' }}'); min-height:45vh; background-size:cover; background-position:center;">
    <div class="container py-5">
        <div class="row align-items-end">
            <div class="col-lg-8">
                <span class="badge mb-3" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">Projet</span>
                <h1>{{ $project->label }}</h1>
                <p class="lead mt-2 mb-0" style="color:rgba(255,255,255,0.85);">
                    <i class="ri-map-pin-line me-1"></i>{{ $project->address ?? '' }}{{ $project->address && $project->city ? ', ' : '' }}{{ $project->city ?? 'Ville non précisée' }}
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Main content --}}
<section class="section-spacer bg-ivory">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                {{-- Description --}}
                <div class="detail-panel">
                    <h2 class="panel-title">À propos du projet</h2>
                    <p class="text-muted-custom mb-0">
                        {{ $project->description ?? 'Aucune description disponible pour ce projet.' }}
                    </p>
                </div>

                {{-- Phases --}}
                <div class="section-header">
                    <p class="section-label mb-1">Programme</p>
                    <h2 class="section-title">Tranches publiées</h2>
                </div>

                @forelse($phases as $phase)
                    <div class="detail-panel">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h3 class="h5" style="font-family:var(--font-display); color:var(--navy); font-weight:500;">{{ $phase->name }}</h3>
                                <p class="small text-muted-custom mb-0">Réf. {{ $phase->reference }}</p>
                            </div>
                            <span class="badge" style="background:var(--ivory); color:var(--navy); border:1px solid var(--border); font-weight:500;">
                                {{ $phase->properties->count() }} bien{{ $phase->properties->count() > 1 ? 's' : '' }}
                            </span>
                        </div>
                        <p class="text-muted-custom">{{ $phase->description ?? 'Aucune description disponible.' }}</p>

                        @if($phase->properties->isNotEmpty())
                            <hr class="my-4" style="border-color:var(--border);">
                            <h4 class="h6 mb-3" style="font-family:var(--font-display); color:var(--navy); font-weight:500;">Biens disponibles</h4>
                            <div class="row g-3">
                                @foreach($phase->properties as $property)
                                    <div class="col-md-6">
                                        <div class="d-flex gap-3 p-3 rounded-3 border position-relative" style="background:var(--white); border-color:var(--border) !important;">
                                            <div class="flex-shrink-0 rounded-2 overflow-hidden" style="width:90px;height:90px;background:var(--ivory);">
                                                @if($property->coverImage)
                                                    <img src="{{ $property->coverImage->url }}" alt="{{ $property->title }}" class="w-100 h-100" style="object-fit:cover;">
                                                @else
                                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted-custom">
                                                        <i class="ri-home-5-line fs-4"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex-grow-1 min-width-0">
                                                <div class="fw-semibold text-navy text-truncate">{{ $property->title }}</div>
                                                <div class="small text-muted-custom text-truncate">{{ $property->propertyType?->name ?? 'Bien' }}</div>
                                                <div class="fw-semibold small mt-1" style="color:var(--gold);">{{ number_format($property->price, 0, ',', ' ') }} DH</div>
                                                <a href="{{ route('public.properties.show', array_filter(['reference' => $property->reference, 'connection' => $property->maquetteApiConnection?->public_id, 'project' => $property->maquetteApiConnection ? null : $project->reference])) }}" class="stretched-link small text-decoration-none" style="color:var(--navy-soft);">Voir le bien</a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="empty-state">
                        <i class="ri-stack-line"></i>
                        <p class="mb-0">Aucune tranche publiée pour ce projet.</p>
                    </div>
                @endforelse
            </div>

            {{-- Sidebar --}}
            <div class="col-lg-4">
                <div class="detail-panel">
                    <h3 class="panel-title">Informations</h3>
                    <dl class="detail-info-list mb-4">
                        <dt>Référence</dt>
                        <dd>{{ $project->reference }}</dd>
                        <dt>Ville</dt>
                        <dd>{{ $project->city ?? 'Non précisée' }}</dd>
                        <dt>Adresse</dt>
                        <dd>{{ $project->address ?? 'Non précisée' }}</dd>
                        <dt>Date d'ouverture</dt>
                        <dd>{{ $project->opening_date?->format('d/m/Y') ?? 'Non précisée' }}</dd>
                        <dt>Tranches publiées</dt>
                        <dd>{{ $phases->count() }}</dd>
                    </dl>
                    <a href="{{ route('public.properties.index') }}" class="btn btn-navy w-100">
                        <i class="ri-search-line"></i>Voir tous les biens
                    </a>
                </div>
            </div>
        </div>

        {{-- Inquiry form --}}
        <div class="row g-5 mt-1" id="contact-form">
            <div class="col-lg-8">
                <div class="detail-panel">
                    <h3 class="panel-title">Demander des informations sur ce projet</h3>
                    <form action="{{ route('public.inquiry.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="inquiry_type" value="info_project">
                        <input type="hidden" name="project_reference" value="{{ $project->reference }}">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small text-muted-custom">Prénom *</label>
                                <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" required>
                                @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted-custom">Nom *</label>
                                <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" required>
                                @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted-custom">Téléphone *</label>
                                <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted-custom">Email</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label small text-muted-custom">Message</label>
                                <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-gold">
                                    <i class="ri-send-plane-line"></i>Envoyer ma demande
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
