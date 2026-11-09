@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Détail du statut')
@section('content')

<style>
    .property-status-show-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .property-status-show-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .property-status-show-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .property-status-show-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .property-status-show-page .card-body{ padding:28px; background:var(--porcelain); }
    .property-status-show-page .info-row{ display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--line); }
    .property-status-show-page .info-label{ font-size:.82rem; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:.03em; }
    .property-status-show-page .info-value{ font-weight:600; color:var(--text); }
    .property-status-show-page .status-dot{
        width:14px; height:14px; border-radius:50%; display:inline-block; margin-right:8px; vertical-align:middle;
    }
    .property-status-show-page .badge{
        font-weight:600; font-size:.74rem; padding:6px 10px; border-radius:999px;
    }
</style>

<div class="container-fluid property-status-show-page">

    <div class="mb-3">
        <a href="{{ route('property-statuses.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-4">
                <span class="status-dot" style="background-color:{{ $propertyStatus->color }}"></span>
                {{ $propertyStatus->name }}
            </h5>

            <div class="info-row">
                <span class="info-label">Code</span>
                <span class="info-value"><code>{{ $propertyStatus->code }}</code></span>
            </div>

            <div class="info-row">
                <span class="info-label">Couleur</span>
                <span class="info-value">{{ $propertyStatus->color }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Icône</span>
                <span class="info-value">{{ $propertyStatus->icon ?: '—' }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Ordre</span>
                <span class="info-value">{{ $propertyStatus->sort_order }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Par défaut</span>
                <span class="info-value">
                    @if($propertyStatus->is_default)
                        <span class="badge bg-success">Oui</span>
                    @else
                        <span class="badge bg-secondary">Non</span>
                    @endif
                </span>
            </div>

            <div class="info-row" style="border-bottom:none;">
                <span class="info-label">Actif</span>
                <span class="info-value">
                    @if($propertyStatus->active)
                        <span class="badge bg-success">Actif</span>
                    @else
                        <span class="badge bg-danger">Inactif</span>
                    @endif
                </span>
            </div>
        </div>
    </div>

</div>

@endsection
