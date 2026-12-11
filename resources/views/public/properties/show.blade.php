@extends('public.layouts.app')

@section('title', ($property->title ?? 'Bien') . ' | ' . config('app.name', 'Portail immobilier'))

@section('content')

@php
    if (!isset($plan3dUrl) || !isset($plan2dUrl)) {
        $plan3dUrl = $plan3dUrl ?? null;
        $plan2dUrl = $plan2dUrl ?? null;

        $codeCandidates = array_unique(array_filter([
            $property->reference,
            $property->maquette_reference,
            preg_match('/(I[1-6][A-Za-z0-9]{2,3})/i', (string) $property->title, $m) ? strtoupper($m[1]) : null,
            preg_match('/(I[1-6][A-Za-z0-9]{2,3})/i', (string) $property->reference, $m) ? strtoupper($m[1]) : null,
            strtoupper(trim((string) $property->reference)),
            strtoupper(trim((string) $property->title)),
        ]));

        foreach ($codeCandidates as $code) {
            if (!$code || preg_match('/[\/\\\\]|\.\./', $code)) {
                continue;
            }

            if (!$plan3dUrl && file_exists(public_path("plans/{$code}_3D.jpg"))) {
                $plan3dUrl = asset("plans/{$code}_3D.jpg");
            }

            if (!$plan2dUrl && file_exists(public_path("plans/{$code}_2D.jpg"))) {
                $plan2dUrl = asset("plans/{$code}_2D.jpg");
            }

            if ($plan3dUrl && $plan2dUrl) {
                break;
            }
        }
    }

    $heroImage = $property->coverImage?->url
        ?? $plan3dUrl
        ?? 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1920&q=80';
@endphp

{{-- Hero --}}
<section class="detail-hero"
         style="background-image: linear-gradient(180deg, rgba(11,31,51,0.3) 0%, rgba(11,31,51,0.85) 100%), url('{{ $heroImage }}'); min-height:45vh;">
    <div class="container py-5">
        <div class="row align-items-end">
            <div class="col-lg-8">
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <span class="badge" style="background:var(--gold); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); text-transform:uppercase; font-size:0.75rem; letter-spacing:0.05em; font-weight:600;">
                        {{ $property->propertyType?->name ?? 'Bien' }}
                    </span>
                    <span class="badge" style="background:rgba(255,255,255,0.15); color:var(--white); padding:0.5rem 1rem; border-radius:var(--radius); font-size:0.75rem; font-weight:500;">
                        {{ $property->propertyStatus?->name ?? 'Disponible' }}
                    </span>
                    @if($property->is_featured)
                        <span class="badge" style="background:var(--white); color:var(--navy); padding:0.5rem 1rem; border-radius:var(--radius); font-size:0.75rem; font-weight:500;">
                            <i class="ri-star-line me-1"></i>À la une
                        </span>
                    @endif
                </div>
                <h1>{{ $property->title }}</h1>
                <p class="lead mt-2 mb-0" style="color:rgba(255,255,255,0.85);">
                    <i class="ri-map-pin-line me-1"></i>{{ $property->phase?->project?->label ?? 'Projet' }} — {{ $property->phase?->project?->city ?? 'Ville non précisée' }}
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
                {{-- Gallery / Plans 2D & 3D --}}
                <div class="detail-panel p-0 overflow-hidden shadow-sm mb-4">
                    <div class="row g-0">
                        @if($plan3dUrl || $plan2dUrl)
                            {{-- Cadre 1 (Grand, col-lg-8) : Visualisation 3D --}}
                            <div class="col-lg-8">
                                <div class="gallery-main position-relative" style="background:#0b1f33; height:440px; border-radius:0;">
                                    <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 text-white shadow-sm" style="background:rgba(11,31,51,0.85); backdrop-filter:blur(4px); font-size:0.75rem; font-weight:600; letter-spacing:0.5px; border-radius:6px; z-index:3;">
                                        <i class="ri-cube-line me-1" style="color:var(--gold);"></i>Visualisation 3D
                                    </span>
                                    @if($plan3dUrl)
                                        <a href="{{ $plan3dUrl }}" target="_blank" class="position-absolute top-0 end-0 m-3 btn btn-sm shadow-sm py-1 px-3" style="background:rgba(255,255,255,0.92); font-size:0.75rem; font-weight:600; z-index:3; color:var(--navy); border-radius:6px;" title="Agrandir la vue 3D">
                                            <i class="ri-fullscreen-line me-1"></i>Plein écran
                                        </a>
                                        <a href="{{ $plan3dUrl }}" target="_blank" class="d-block w-100 h-100">
                                            <img src="{{ $plan3dUrl }}" alt="Vue 3D {{ $property->title }}" style="width:100%; height:100%; object-fit:cover;">
                                        </a>
                                    @else
                                        <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-white-50">
                                            <i class="ri-cube-line fs-1 mb-2"></i>
                                            <small>Visualisation 3D non disponible</small>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Cadre 2 (Petit, col-lg-4) : Plan 2D --}}
                            <div class="col-lg-4">
                                <div class="h-100 position-relative d-flex flex-column justify-content-between p-3" style="min-height:440px; background:var(--white); border-left:1px solid var(--line);">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge" style="background:var(--navy); color:var(--white); font-size:0.75rem; font-weight:600; padding:6px 10px; border-radius:6px;">
                                            <i class="ri-layout-2-line text-info me-1"></i>Plan 2D
                                        </span>
                                        @if($plan2dUrl)
                                            <a href="{{ $plan2dUrl }}" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size:0.75rem; font-weight:500; border-radius:6px;" title="Ouvrir le plan en grand">
                                                <i class="ri-zoom-in-line me-1"></i>Agrandir
                                            </a>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1 d-flex align-items-center justify-content-center overflow-hidden rounded border bg-light p-2" style="min-height:330px;">
                                        @if($plan2dUrl)
                                            <a href="{{ $plan2dUrl }}" target="_blank" class="d-flex align-items-center justify-content-center w-100 h-100 text-decoration-none">
                                                <img src="{{ $plan2dUrl }}" alt="Plan 2D {{ $property->title }}" style="max-width:100%; max-height:330px; width:auto; height:auto; object-fit:contain;" class="mx-auto d-block">
                                            </a>
                                        @else
                                            <div class="text-center text-muted-custom py-4">
                                                <i class="ri-layout-2-line fs-2 mb-2 d-block"></i>
                                                <small>Plan 2D non disponible</small>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-center mt-2">
                                        <small class="text-muted" style="font-size:0.75rem;">
                                            <i class="ri-information-line me-1 text-primary"></i>Plan d'architecte coté — {{ $property->reference }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        @else
                            {{-- Fallback classique : Cover et Galerie de photos CRM --}}
                            <div class="col-lg-8">
                                <div class="gallery-main">
                                    @if($property->coverImage)
                                        <img src="{{ $property->coverImage->url }}" alt="{{ $property->title }}">
                                    @elseif($property->images->first())
                                        <img src="{{ $property->images->first()->url }}" alt="{{ $property->title }}">
                                    @else
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted-custom">
                                            <i class="ri-home-5-line" style="font-size:4rem;"></i>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="p-3 h-100 overflow-auto" style="max-height:420px; background:var(--white);">
                                    <h4 class="h6 mb-3" style="font-family:var(--font-display); color:var(--navy); font-weight:500;">Galerie</h4>
                                    <div class="row g-2">
                                        @forelse($property->images as $image)
                                            <div class="col-6 col-lg-12">
                                                <div class="gallery-thumb">
                                                    <img src="{{ $image->url }}" alt="{{ $image->original_name ?? $property->title }}">
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12">
                                                <div class="text-center text-muted-custom py-4">
                                                    <i class="ri-image-line fs-2 mb-2 d-block"></i>
                                                    <small>Aucune photo disponible.</small>
                                                </div>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Description --}}
                <div class="detail-panel">
                    <h2 class="panel-title">Description</h2>
                    <p class="text-muted-custom mb-0">
                        {{ $property->description ?? 'Aucune description disponible pour ce bien.' }}
                    </p>
                </div>

                {{-- Photos additionnelles du bien (si présentes avec plans) --}}
                @if($property->images->count() > 0 && ($plan3dUrl || $plan2dUrl))
                    <div class="detail-panel">
                        <h2 class="panel-title mb-3"><i class="ri-image-line me-2 text-primary"></i>Photos du bien</h2>
                        <div class="row g-3">
                            @foreach($property->images as $image)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="{{ $image->url }}" target="_blank" class="d-block overflow-hidden rounded border shadow-sm" style="height:140px;">
                                        <img src="{{ $image->url }}" alt="{{ $image->original_name ?? $property->title }}" style="width:100%; height:100%; object-fit:cover;">
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Dynamic features --}}
                @php
                    $legacyFields = collect($property->dynamic_fields ?? []);
                    $publicDynamicFields = $legacyFields
                        ->reject(fn ($value, $key) => \App\Support\PropertyCoreAttributeMap::field((string) $key) !== null)
                        ->all();
                    foreach (array_keys($publicDynamicFields) as $legacyHeading) {
                        $normalizedHeading = \App\Support\AttributeHeadingNormalizer::normalize((string) $legacyHeading);
                        $matchingAttributeValues = $property->attributeValues->filter(function ($entry) use ($normalizedHeading, $property) {
                            $attribute = $entry->attribute;
                            if (!$attribute || $attribute->status !== 'approved' || !$attribute->is_active) {
                                return false;
                            }
                            if ($attribute->propertyTypes->isNotEmpty() && !$attribute->propertyTypes->contains('id', (int) $property->property_type_id)) {
                                return false;
                            }
                            return collect([$attribute->column_name, ...($attribute->aliases ?? [])])
                                ->contains(fn ($heading) => \App\Support\AttributeHeadingNormalizer::normalize((string) $heading) === $normalizedHeading);
                        });
                        if ($matchingAttributeValues->count() === 1) {
                            $typedValue = $matchingAttributeValues->first()->typedValue();
                            if ($typedValue === null) {
                                unset($publicDynamicFields[$legacyHeading]);
                            } else {
                                $publicDynamicFields[$legacyHeading] = $typedValue;
                            }
                        }
                    }
                    foreach (\App\Support\PropertyCoreAttributeMap::fields() as $coreField) {
                        if ($property->getAttribute($coreField) !== null) {
                            $publicDynamicFields[$coreField] = $property->getAttribute($coreField);
                            continue;
                        }
                        $legacyCoreValues = $legacyFields
                            ->filter(fn ($value, $key) => is_string($key) && \App\Support\PropertyCoreAttributeMap::field($key) === $coreField && $value !== null && $value !== '')
                            ->unique(fn ($value) => serialize($value));
                        if ($legacyCoreValues->count() === 1) {
                            $publicDynamicFields[$coreField] = $legacyCoreValues->first();
                        }
                    }
                @endphp
                @if($publicDynamicFields !== [])
                    <div class="detail-panel">
                        <h2 class="panel-title">Caractéristiques</h2>
                        <div class="row g-3 feature-grid">
                            @foreach($publicDynamicFields as $key => $value)
                                <div class="col-sm-6 col-lg-4">
                                    <div class="feature-item">
                                        <div class="feature-label">{{ match ($key) {
                                            'floor' => 'Étage',
                                            'surface_habitable' => 'Surface habitable',
                                            'surface_terrasse' => 'Surface terrasse',
                                            'surface_cadastrale' => 'Surface cadastrale',
                                            'has_2d' => 'Plan 2D',
                                            'has_3d' => 'Plan 3D',
                                            'id_gesimo' => 'ID GESIMO',
                                            default => ucfirst(str_replace('_', ' ', $key)),
                                        } }}</div>
                                        <div class="feature-value">
                                            @if(is_bool($value))
                                                {{ $value ? 'Oui' : 'Non' }}
                                            @else
                                                {{ $value }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Project & phase --}}
                <div class="detail-panel">
                    <h2 class="panel-title">Projet et tranche</h2>
                    <div class="row g-3 feature-grid">
                        <div class="col-sm-6">
                            <div class="feature-item">
                                <div class="feature-label">Projet</div>
                                <div class="feature-value">
                                    @if($property->phase?->project)
                                        <a href="{{ route('public.projects.show', $property->phase->project->reference) }}" class="text-decoration-none" style="color:var(--gold);">
                                            {{ $property->phase->project->label }}
                                        </a>
                                    @else
                                        Non précisé
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="feature-item">
                                <div class="feature-label">Tranche</div>
                                <div class="feature-value">{{ $property->phase?->name ?? 'Non précisée' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="col-lg-4">
                <div class="detail-panel">
                    <div class="detail-price mb-2">
                        {{ number_format($property->price, 0, ',', ' ') }} DH
                        <small>Prix affiché hors charges éventuelles.</small>
                    </div>
                    <hr class="my-4" style="border-color:var(--border);">
                    <dl class="detail-info-list">
                        <dt>Référence</dt>
                        <dd>{{ $property->reference }}</dd>
                        <dt>Type</dt>
                        <dd>{{ $property->propertyType?->name ?? 'Non précisé' }}</dd>
                        <dt>Statut</dt>
                        <dd>{{ $property->propertyStatus?->name ?? 'Disponible' }}</dd>
                        @if($property->surface)
                            <dt>Surface</dt>
                            <dd>{{ number_format($property->surface, 2, ',', ' ') }} m²</dd>
                        @endif
                        <dt>Ville</dt>
                        <dd>{{ $property->phase?->project?->city ?? 'Non précisée' }}</dd>
                    </dl>
                    @if(!empty($maquetteData))
                        <div class="detail-panel mt-4">
                            <h2 class="panel-title">
                                Informations techniques de la maquette
                            </h2>

                            <div class="row g-3">
                                @php
                                    $features = [
                                        'Étage' => $maquetteData['floor'] ?? null,
                                        'Pièces' => $maquetteData['rooms'] ?? null,
                                        'Chambres' => $maquetteData['bedrooms'] ?? null,
                                        'Salles de bain' => $maquetteData['bathrooms'] ?? null,
                                        'Orientation' => $maquetteData['orientation'] ?? null,
                                        'Vue' => $maquetteData['view'] ?? null,
                                    ];

                                    $features = array_filter(
                                        $features,
                                        fn($value) => is_scalar($value)
                                            && (string) $value !== ''
                                    );
                                @endphp

                                @foreach($features as $label => $value)
                                    <div class="col-md-4">
                                        <div class="feature-item">
                                            <div class="feature-label">
                                                {{ $label }}
                                            </div>
                                            <div class="feature-value">
                                                {{ $value }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if(!empty($maquetteData['element_id']))
                                <small class="text-muted-custom d-block mt-3">
                                    BIM Element:
                                    {{ $maquetteData['element_id'] }}
                                </small>
                            @endif
                        </div>
                    @endif

                    <div class="d-grid gap-2 mt-4">
                        @if($property->propertyStatus?->code === 'available')
                            @php
                                $acquireParams = ['reference' => $property->reference];
                                if ($property->maquetteApiConnection) {
                                    $acquireParams['connection'] = $property->maquetteApiConnection->public_id;
                                } elseif ($property->phase?->project) {
                                    $acquireParams['project'] = $property->phase->project->reference;
                                }
                            @endphp
                            <a href="{{ route('public.acquisition-requests.create', $acquireParams) }}" class="btn btn-gold btn-lg shadow-sm">
                                <i class="ri-shopping-cart-2-line me-1"></i> Acheter / Réserver ce bien
                            </a>
                        @endif
                        <a href="#contact-form" class="btn btn-outline-navy">
                            <i class="ri-calendar-check-line me-1"></i> Demander une visite
                        </a>
                        <a href="{{ route('public.home') }}#contact" class="btn btn-outline-secondary">
                            <i class="ri-phone-line me-1"></i> Autre demande
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Inquiry form --}}
        <div class="row g-5 mt-1" id="contact-form">
            <div class="col-lg-8">
                <div class="detail-panel">
                    <h3 class="panel-title mb-3">Intéressé par ce bien ?</h3>

                    <ul class="nav nav-pills mb-4" id="inquiryTypeTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="visit-tab" data-bs-toggle="tab" data-bs-target="#visit-form" type="button" role="tab" aria-controls="visit-form" aria-selected="true">
                                <i class="ri-calendar-check-line me-1"></i>Visiter
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info-form" type="button" role="tab" aria-controls="info-form" aria-selected="false">
                                <i class="ri-information-line me-1"></i>Infos
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="inquiryTypeTabContent">
                        {{-- Visite --}}
                        <div class="tab-pane fade show active" id="visit-form" role="tabpanel" aria-labelledby="visit-tab">
                            <form action="{{ route('public.inquiry.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="inquiry_type" value="visit">
                                <input type="hidden" name="property_reference" value="{{ $property->reference }}">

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
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted-custom">Date souhaitée</label>
                                        <input type="date" name="preferred_date" class="form-control @error('preferred_date') is-invalid @enderror" value="{{ old('preferred_date') }}">
                                        @error('preferred_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted-custom">Heure souhaitée</label>
                                        <input type="time" name="preferred_time" class="form-control @error('preferred_time') is-invalid @enderror" value="{{ old('preferred_time') }}">
                                        @error('preferred_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small text-muted-custom">Message</label>
                                        <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-gold">
                                            <i class="ri-send-plane-line"></i>Envoyer ma demande de visite
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        {{-- Informations --}}
                        <div class="tab-pane fade" id="info-form" role="tabpanel" aria-labelledby="info-tab">
                            <form action="{{ route('public.inquiry.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="inquiry_type" value="info_property">
                                <input type="hidden" name="property_reference" value="{{ $property->reference }}">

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
                                        <label class="form-label small text-muted-custom">Votre demande</label>
                                        <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror" placeholder="Je souhaite obtenir plus d'informations sur ce bien...">{{ old('message') }}</textarea>
                                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-navy">
                                            <i class="ri-send-plane-line"></i>Envoyer ma demande d'informations
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
