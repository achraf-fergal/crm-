@extends('layouts.admin-pro')

@section('page-eyebrow', 'Espace client')
@section('page-title', 'Mes biens')

@php
if (! function_exists('mybiens_typeBadge')) {
    function mybiens_typeBadge(string $type): string {
        $map = [
            'purchase'    => ['bg' => '#DBEAFE', 'text' => '#1D4ED8', 'label' => 'Demande d\'achat',       'icon' => 'ri-home-heart-line'],
            'reservation' => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Demande de réservation', 'icon' => 'ri-bookmark-line'],
        ];
        $s = $map[$type] ?? ['bg' => '#F1F5F9', 'text' => '#64748B', 'label' => ucfirst($type), 'icon' => 'ri-question-line'];
        return '<span class="badge" style="background-color:' . $s['bg'] . '; color:' . $s['text'] . '; font-weight:600; font-size:.75rem; padding:.35em .7em;">'
            . '<i class="' . $s['icon'] . ' me-1"></i>' . e($s['label'])
            . '</span>';
    }
}

if (! function_exists('mybiens_statusBadge')) {
    function mybiens_statusBadge(string $status): string {
        $map = [
            'new'                  => ['bg' => '#E0F2FE', 'text' => '#0369A1', 'label' => 'Nouvelle'],
            'assigned'             => ['bg' => '#FEF3C7', 'text' => '#B45309', 'label' => 'Assignée'],
            'processed'            => ['bg' => '#D1FAE5', 'text' => '#059669', 'label' => 'Traitée'],
            'closed'               => ['bg' => '#F1F5F9', 'text' => '#475569', 'label' => 'Clôturée'],
            'converted'            => ['bg' => '#D1FAE5', 'text' => '#065F46', 'label' => 'Convertie'],
            'cancelled'            => ['bg' => '#FEE2E2', 'text' => '#DC2626', 'label' => 'Annulée'],
            'reschedule_requested' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'label' => 'Report demandé'],
        ];
        $s = $map[$status] ?? ['bg' => '#F1F5F9', 'text' => '#64748B', 'label' => ucfirst($status)];
        return '<span class="badge" style="background-color:' . $s['bg'] . '; color:' . $s['text'] . '; font-weight:500; font-size:.75rem; padding:.3em .6em;">'
            . e($s['label']) . '</span>';
    }
}
@endphp

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="text-muted small">Espace client</div>
            <h3 class="mb-1">Mes biens</h3>
            <p class="text-muted mb-0">Mes demandes d'achat et de réservation</p>
        </div>
        <a href="{{ route('public.properties.index') }}" class="btn btn-outline-primary">
            <i class="ri-building-line me-1"></i> Catalogue des biens
        </a>
    </div>

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3 px-2">
                <div class="fs-2 fw-bold text-primary">{{ $summary['total'] }}</div>
                <div class="small text-muted mt-1">Total des demandes</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3 px-2">
                <div class="fs-2 fw-bold" style="color:#1D4ED8;">{{ $summary['achats'] }}</div>
                <div class="small text-muted mt-1"><i class="ri-home-heart-line me-1"></i>Demandes d'achat</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3 px-2">
                <div class="fs-2 fw-bold" style="color:#B45309;">{{ $summary['reservations'] }}</div>
                <div class="small text-muted mt-1"><i class="ri-bookmark-line me-1"></i>Demandes de réservation</div>
            </div>
        </div>
    </div>

    {{-- Filter tabs --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        @foreach(['all' => 'Tous', 'purchase' => 'Achats', 'reservation' => 'Réservations'] as $key => $label)
            <a href="{{ route('dashboard.my-properties', ['type' => $key]) }}"
               class="btn btn-sm {{ $filter === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Property cards --}}
    @if($inquiries->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="ri-building-2-line fs-1 text-muted mb-3 d-block"></i>
                <h5 class="text-muted">Aucune demande pour le moment</h5>
                <p class="text-muted mb-4">
                    Vous n'avez pas encore soumis de demande d'achat ou de réservation.<br>
                    Explorez notre catalogue pour trouver votre futur appartement.
                </p>
                <a href="{{ route('public.properties.index') }}" class="btn btn-primary">
                    <i class="ri-building-line me-1"></i> Voir les biens disponibles
                </a>
            </div>
        </div>
    @else
        <div class="row g-4">
            @foreach($inquiries as $inquiry)
                @php $property = $inquiry->property; @endphp
                @if(! $property) @continue @endif

                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden">

                        {{-- Cover image --}}
                        <div class="position-relative">
                            @if($property->coverImage)
                                <img src="{{ $property->coverImage->url }}"
                                     alt="{{ $property->title }}"
                                     style="height:200px;object-fit:cover;width:100%;">
                            @else
                                <div class="d-flex align-items-center justify-content-center bg-light"
                                     style="height:200px;">
                                    <i class="ri-home-4-line fs-1 text-muted"></i>
                                </div>
                            @endif

                            {{-- Type badge overlay --}}
                            <div class="position-absolute top-0 start-0 m-2">
                                {!! mybiens_typeBadge($inquiry->inquiry_type) !!}
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column gap-2">

                            {{-- Inquiry status + reference --}}
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
                                {!! mybiens_statusBadge($inquiry->status) !!}
                                <span class="small text-muted">{{ $inquiry->reference }}</span>
                            </div>

                            {{-- Property reference + title --}}
                            <div class="small text-muted">Réf. bien : {{ $property->reference }}</div>
                            <h5 class="mb-0 lh-sm">{{ $property->title }}</h5>

                            {{-- Project / type --}}
                            <div class="small text-muted">
                                @if($property->phase?->project?->label)
                                    <i class="ri-map-pin-line me-1"></i>{{ $property->phase->project->label }}
                                @endif
                                @if($property->propertyType?->name)
                                    · {{ $property->propertyType->name }}
                                @endif
                            </div>

                            {{-- Specs --}}
                            <div class="d-flex flex-wrap gap-3 small text-muted">
                                @if($property->surface)
                                    <span><i class="ri-aspect-ratio-line me-1"></i>{{ number_format((float)$property->surface, 0, ',', ' ') }} m²</span>
                                @endif
                                @if(isset($property->dynamic_fields['rooms']))
                                    <span><i class="ri-hotel-bed-line me-1"></i>{{ $property->dynamic_fields['rooms'] }} pièces</span>
                                @endif
                            </div>

                            {{-- Price --}}
                            @if($property->price)
                                <div class="fw-semibold">
                                    <i class="ri-price-tag-3-line me-1 text-muted"></i>{{ format_money($property->price, 0) }}
                                </div>
                            @endif

                            {{-- Acquisition details from inquiry --}}
                            @if($inquiry->details)
                                @php
                                    $d = $inquiry->details;
                                    $budget = $d['estimated_budget'] ?? $d['budget'] ?? null;
                                    $timeline = $d['purchase_timeline'] ?? $d['reservation_timeline'] ?? null;
                                    $financing = $d['financing_mode'] ?? null;
                                @endphp
                                <div class="small border-top pt-2 mt-1 d-flex flex-column gap-1">
                                    @if($budget)
                                        <div class="text-muted"><i class="ri-wallet-line me-1"></i>Budget estimé : <strong>{{ format_money($budget, 0) }}</strong></div>
                                    @endif
                                    @if($timeline)
                                        <div class="text-muted"><i class="ri-time-line me-1"></i>Délai : {{ $timeline }}</div>
                                    @endif
                                    @if($financing)
                                        <div class="text-muted"><i class="ri-bank-line me-1"></i>Financement : {{ $financing }}</div>
                                    @endif
                                </div>
                            @endif

                            {{-- Date --}}
                            <div class="small text-muted border-top pt-2 mt-1">
                                <i class="ri-calendar-line me-1"></i>Demande soumise le {{ $inquiry->created_at->format('d/m/Y') }}
                            </div>

                            {{-- CTA Buttons --}}
                            <div class="mt-auto pt-2 d-flex flex-column gap-2">
                                @if(!empty($inquiry->signed_document))
                                    {{-- Contrat signé existant --}}
                                    <a href="{{ route('dashboard.my-properties.signed-contract', $inquiry->eligible_transaction) }}"
                                       class="btn btn-success w-100 btn-sm">
                                        <i class="ri-file-shield-2-line me-1"></i> Télécharger le contrat signé
                                    </a>
                                @elseif(!empty($inquiry->eligible_transaction))
                                    {{-- Projet de contrat non signé lié à une transaction --}}
                                    <a href="{{ route('dashboard.my-properties.contract-draft', $inquiry->eligible_transaction) }}"
                                       class="btn btn-primary w-100 btn-sm">
                                        <i class="ri-file-text-line me-1"></i> Télécharger le projet de contrat
                                    </a>
                                @elseif(in_array($inquiry->inquiry_type, ['purchase', 'reservation']) && $property)
                                    {{-- Projet de contrat non signé généré depuis la demande --}}
                                    <a href="{{ route('dashboard.my-properties.inquiry-contract-draft', $inquiry) }}"
                                       class="btn btn-primary w-100 btn-sm">
                                        <i class="ri-file-text-line me-1"></i> Télécharger le projet de contrat
                                    </a>
                                @endif

                                <a href="{{ route('dashboard.my-properties.download-pdf', $property) }}"
                                   class="btn btn-outline-danger w-100 btn-sm">
                                    <i class="ri-file-pdf-line me-1"></i> Télécharger la fiche PDF
                                </a>
                                <a href="{{ route('public.properties.show', $property->reference) }}"
                                   class="btn btn-outline-primary w-100 btn-sm">
                                    <i class="ri-eye-line me-1"></i> Voir la fiche du bien
                                </a>
                            </div>

                        </div>{{-- /card-body --}}
                    </div>{{-- /card --}}
                </div>{{-- /col --}}
            @endforeach
        </div>{{-- /row --}}

        {{-- Pagination --}}
        @if($inquiries->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $inquiries->links() }}
            </div>
        @endif
    @endif

</div>{{-- /container-fluid --}}
@endsection
