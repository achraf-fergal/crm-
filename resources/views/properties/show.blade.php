@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Détails du bien immobilier')

@section('content')

<style>

    .property-show-page{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --card:#FFFFFF;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .property-show-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        text-decoration:none;
        padding:6px 2px;
        border-bottom:1px solid transparent;
    }

    .property-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .property-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .property-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .property-show-page label.fw-bold{
        color:var(--text-muted)!important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600!important;
    }

    .property-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .property-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
    }

    .property-show-page .badge.bg-success{
        background:#2E4F3F!important;
    }

    .property-show-page .badge.bg-warning{
        background:#C9A227!important;
        color:#1F4739!important;
    }

    .property-show-page .badge.bg-danger{
        background:#8C3F2C!important;
    }

    .property-show-page .card-footer{
        background:#fff;
        border-top:1px solid var(--line);
        padding:18px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .property-show-page .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

    .property-show-page .btn-warning:hover{
        background:var(--gold-light);
    }

    .property-show-page .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

    .property-show-page .gallery-img{
        height:160px;
        width:100%;
        object-fit:cover;
        border-radius:10px;
        cursor:zoom-in;
        transition:transform .2s ease, box-shadow .2s ease;
    }

    .property-show-page .gallery-img:hover{
        transform:scale(1.03);
        box-shadow:0 6px 18px rgba(0,0,0,.18);
    }

    /* Lightbox */

    .lightbox-modal .modal-dialog{
        max-width:90vw;
        margin:2.5vh auto;
    }

    .lightbox-modal .modal-content{
        background:transparent;
        border:none;
    }

    .lightbox-modal .modal-body{
        position:relative;
        padding:0;
        display:flex;
        align-items:center;
        justify-content:center;
        min-height:70vh;
    }

    .lightbox-modal img{
        max-width:100%;
        max-height:85vh;
        object-fit:contain;
        border-radius:10px;
    }

    .lightbox-modal .btn-close{
        position:absolute;
        top:-6px;
        right:-6px;
        background:#fff;
        border-radius:50%;
        opacity:1;
        padding:10px;
        z-index:10;
    }

    .lightbox-modal .lightbox-nav{
        position:absolute;
        top:50%;
        transform:translateY(-50%);
        background:rgba(31,71,57,.85);
        border:none;
        color:#fff;
        width:44px;
        height:44px;
        border-radius:50%;
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:1.3rem;
        z-index:10;
    }

    .lightbox-modal .lightbox-nav:hover{
        background:var(--emerald);
    }

    .lightbox-modal .lightbox-prev{
        left:8px;
    }

    .lightbox-modal .lightbox-next{
        right:8px;
    }

    .lightbox-modal .lightbox-caption{
        position:absolute;
        bottom:-38px;
        left:0;
        right:0;
        text-align:center;
        color:#fff;
        font-size:.85rem;
    }

</style>

<div class="container-fluid property-show-page">

    <div class="mb-3">

        <a href="{{ route('properties.index') }}"
           class="btn-back">

            <i class="bi bi-arrow-left"></i>

            Retour à la liste

        </a>

    </div>

    @if($property->images->isNotEmpty())

    <div class="card mb-3">

        <div class="card-body">

            <div class="row g-2">

                @foreach($property->images as $index => $image)

                <div class="col-md-3">

                    <div class="position-relative">

                        <img src="{{ $image->url }}"
                             class="gallery-img"
                             alt="{{ $image->original_name }}"
                             data-bs-toggle="modal"
                             data-bs-target="#lightboxModal"
                             data-index="{{ $index }}">

                        @if($image->is_cover)

                            <span class="badge bg-warning position-absolute top-0 end-0 m-2">
                                Couverture
                            </span>

                        @endif

                    </div>

                </div>

                @endforeach

            </div>

        </div>

    </div>

    {{-- Lightbox modal --}}

    <div class="modal fade lightbox-modal" id="lightboxModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>

                <div class="modal-body">

                    @if($property->images->count() > 1)

                        <button type="button" class="lightbox-nav lightbox-prev" id="lightboxPrev">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                    @endif

                    <img id="lightboxImage" src="" alt="">

                    @if($property->images->count() > 1)

                        <button type="button" class="lightbox-nav lightbox-next" id="lightboxNext">
                            <i class="bi bi-chevron-right"></i>
                        </button>

                    @endif

                    <div class="lightbox-caption" id="lightboxCaption"></div>

                </div>

            </div>

        </div>

    </div>

    <script>

        const galleryImages = @json(
            $property->images->map(function($image){

                return [
                    'url' => $image->url,
                    'name' => $image->original_name,
                ];

            })
        );

        let currentIndex = 0;

        const lightboxImage = document.getElementById('lightboxImage');

        const lightboxCaption = document.getElementById('lightboxCaption');

        const lightboxModalEl = document.getElementById('lightboxModal');

        function showImage(index)
        {

            if(index < 0){

                index = galleryImages.length - 1;

            }

            if(index >= galleryImages.length){

                index = 0;

            }

            currentIndex = index;

            lightboxImage.src = galleryImages[currentIndex].url;

            lightboxCaption.textContent = galleryImages[currentIndex].name ?? '';

        }

        document.querySelectorAll('.gallery-img').forEach(function(img){

            img.addEventListener('click', function(){

                showImage(parseInt(this.dataset.index));

            });

        });

        const prevBtn = document.getElementById('lightboxPrev');

        const nextBtn = document.getElementById('lightboxNext');

        if(prevBtn){

            prevBtn.addEventListener('click', function(){

                showImage(currentIndex - 1);

            });

        }

        if(nextBtn){

            nextBtn.addEventListener('click', function(){

                showImage(currentIndex + 1);

            });

        }

        // Navigation au clavier

        document.addEventListener('keydown', function(e){

            const isOpen = lightboxModalEl.classList.contains('show');

            if(!isOpen){

                return;

            }

            if(e.key === 'ArrowLeft'){

                showImage(currentIndex - 1);

            }

            if(e.key === 'ArrowRight'){

                showImage(currentIndex + 1);

            }

        });

    </script>

    @else

    <div class="alert alert-light border mb-3">

        Aucune photo disponible pour ce bien.

    </div>

    @endif

    <div class="card">

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Référence
                    </label>

                    <div class="form-control">

                        {{ $property->reference }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Titre
                    </label>

                    <div class="form-control">

                        {{ $property->title }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Projet
                    </label>

                    <div class="form-control">

                        {{ $property->phase->project->label }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Tranche
                    </label>

                    <div class="form-control">

                        {{ $property->phase->name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Type de bien
                    </label>

                    <div class="form-control">

                        {{ $property->propertyType->name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Surface
                    </label>

                    <div class="form-control">

                        {{ number_format($property->surface,2) }} m²

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Prix
                    </label>

                    <div class="form-control">

                        {{ number_format($property->price,2,',',' ') }} DH

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Statut
                    </label>

                    <div class="form-control">

                        @if($property->propertyStatus)

                            <span class="badge" style="background-color:{{ $property->propertyStatus->color }}; color:#fff;">

                                {{ $property->propertyStatus->name }}

                            </span>

                        @else

                            <span class="badge bg-secondary">—</span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Référence Maquette</label>
                    <div class="form-control">{{ $property->maquette_reference ?: 'Non associée' }}</div>
                </div>

                <div class="col-md-6 mb-4">
                    <label class="fw-bold">Synchronisation Maquette</label>
                    <div class="form-control">
                        @if($property->latestMaquetteStatusSync)
                            {{ $property->latestMaquetteStatusSync->status }}
                            @if($property->latestMaquetteStatusSync->last_attempt_at)
                                · {{ $property->latestMaquetteStatusSync->last_attempt_at->format('d/m/Y H:i') }}
                            @endif
                            @if($property->latestMaquetteStatusSync->failure_message)
                                <div class="small text-muted">{{ $property->latestMaquetteStatusSync->failure_message }}</div>
                            @endif
                        @else
                            —
                        @endif
                    </div>
                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold">
                        Description
                    </label>

                    <div class="form-control"
                         style="min-height:120px;align-items:flex-start;padding-top:12px;">

                        {{ $property->description ?: 'Aucune description.' }}

                    </div>

                </div>

                @if(!empty($property->dynamic_fields))

                <div class="col-12">

                    <hr>

                    <h5 class="mb-4">

                        Paramètres spécifiques

                    </h5>

                </div>

                @foreach($property->dynamic_fields as $label=>$value)

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">

                        {{ ucfirst(str_replace('_',' ',$label)) }}

                    </label>

                    <div class="form-control">

                        {{ is_bool($value) ? ($value ? 'Oui' : 'Non') : $value }}

                    </div>

                </div>

                @endforeach

                @endif

                <div class="col-md-6">

                    <label class="fw-bold">
                        Créé le
                    </label>

                    <div class="form-control">

                        {{ $property->created_at->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold">
                        Dernière modification
                    </label>

                    <div class="form-control">

                        {{ $property->updated_at->format('d/m/Y H:i') }}

                    </div>

                </div>

            </div>

        </div>
        
        {{-- Historique des visites --}}

        <div class="card-body border-top" style="background:#fff;">

            <h5 class="mb-3">
                Historique des visites
            </h5>

            @include('visit-reports._history', ['context' => 'property'])

        </div>

        {{-- Notes internes --}}
        <div class="card-body border-top" style="background:#fff;">
            @include('components.notes-section', ['noteable' => $property, 'type' => 'property'])
        </div>
        <div class="card-footer">

            @can('properties.edit')

            <a href="{{ route('properties.edit',$property) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil-square"></i>

                Modifier

            </a>

            @endcan

            @can('properties.delete')

            <form action="{{ route('properties.destroy',$property) }}"
                  method="POST">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Supprimer ce bien immobilier ?')">

                    <i class="bi bi-trash"></i>

                    Supprimer

                </button>

            </form>

            @endcan

        </div>

    </div>

</div>

@endsection
