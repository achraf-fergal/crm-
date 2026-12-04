@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Détail de la campagne')
@section('content')

<style>
    .campaign-show-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .campaign-show-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .campaign-show-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .campaign-show-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .campaign-show-page .card-header{
        background:var(--porcelain); border-bottom:1px solid var(--line);
        padding:16px 24px; font-weight:700; color:var(--emerald);
    }
    .campaign-show-page .card-body{ padding:24px; }
    .campaign-show-page .detail-row{ display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--line); }
    .campaign-show-page .detail-row:last-child{ border-bottom:none; }
    .campaign-show-page .detail-label{ color:var(--text-muted); font-weight:600; font-size:.85rem; }
    .campaign-show-page .detail-value{ color:var(--text); font-weight:500; }
    .campaign-show-page .btn-edit{
        background:var(--emerald); border:none; color:#fff; font-weight:600;
        border-radius:999px; padding:8px 18px; font-size:.85rem;
    }
    .campaign-show-page .btn-edit:hover{ background:var(--emerald-2); color:#fff; }
</style>

<div class="container-fluid campaign-show-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('campaigns.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
        @can('campaigns.edit')
            <a href="{{ route('campaigns.edit', $campaign) }}" class="btn btn-edit">
                <i class="bi bi-pencil"></i> Modifier
            </a>
        @endcan
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    {{ $campaign->name }}
                </div>
                <div class="card-body">
                    <div class="detail-row">
                        <span class="detail-label">Référence</span>
                        <span class="detail-value mono">{{ $campaign->reference }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Statut</span>
                        <span class="detail-value">
                            <span class="badge bg-{{ $campaign->status_color }}">{{ $campaign->status_label }}</span>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Type</span>
                        <span class="detail-value">{{ $campaign->type_label }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Canal</span>
                        <span class="detail-value">{{ $campaign->channel_label }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Budget</span>
                        <span class="detail-value">{{ number_format($campaign->budget, 2, ',', ' ') }} MAD</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Période</span>
                        <span class="detail-value">
                            @if($campaign->start_date && $campaign->end_date)
                                Du {{ $campaign->start_date->format('d/m/Y') }} au {{ $campaign->end_date->format('d/m/Y') }}
                            @elseif($campaign->start_date)
                                À partir du {{ $campaign->start_date->format('d/m/Y') }}
                            @elseif($campaign->end_date)
                                Jusqu'au {{ $campaign->end_date->format('d/m/Y') }}
                            @else
                                Non définie
                            @endif
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Audience cible</span>
                        <span class="detail-value">{{ $campaign->target_audience ?: 'Non définie' }}</span>
                    </div>
                    @if($campaign->landing_url)
                        <div class="detail-row">
                            <span class="detail-label">URL de destination</span>
                            <span class="detail-value">
                                <a href="{{ $campaign->landing_url }}" target="_blank">{{ $campaign->landing_url }}</a>
                            </span>
                        </div>
                    @endif
                    <div class="detail-row">
                        <span class="detail-label">Créée par</span>
                        <span class="detail-value">{{ $campaign->creator?->name ?: 'N/A' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date de création</span>
                        <span class="detail-value">{{ $campaign->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Description</div>
                <div class="card-body">
                    {{ $campaign->description ?: 'Aucune description.' }}
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Performance</div>
                <div class="card-body">
                    <div class="detail-row">
                        <span class="detail-label">Prospects générés</span>
                        <span class="detail-value">{{ $campaign->clients->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection
