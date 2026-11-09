@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Détails de la catégorie')

@section('content')

<style>
    .show-page{ --emerald:#1F4739; --gold:#C9A227; --porcelain:#F6F6F3; --line:#E4E4DE; --text:#1C2420; --text-muted:#6B756E; --clay:#B5533C; }
    .show-page .card{ border:1px solid var(--line); border-radius:14px; border-left:3px solid var(--gold); }
    .show-page .info-block{ background:var(--porcelain); border-radius:10px; padding:14px 16px; margin-bottom:16px; }
    .show-page .info-title{ color:var(--text-muted); font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; font-weight:700; margin-bottom:6px; }
    .show-page .info-value{ color:var(--text); font-size:.95rem; font-weight:600; }
    .show-page .btn-back{ color:var(--text-muted); font-weight:600; text-decoration:none; }
    .show-page .btn-back:hover{ color:var(--emerald); }
</style>

<div class="container-fluid show-page">
    <div class="mb-3">
        <a href="{{ route('document-categories.index') }}" class="btn-back"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <div class="card">
        <div class="card-body p-4">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Nom</div>
                        <div class="info-value">{{ $documentCategory->name }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Slug</div>
                        <div class="info-value">{{ $documentCategory->slug }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Ordre</div>
                        <div class="info-value">{{ $documentCategory->sort_order }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Statut</div>
                        <div class="info-value">
                            @if($documentCategory->status)
                                <span class="badge bg-success">Actif</span>
                            @else
                                <span class="badge bg-danger">Inactif</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="info-block">
                        <div class="info-title">Description</div>
                        <div class="info-value">{{ $documentCategory->description ?: '—' }}</div>
                    </div>
                </div>
            </div>
            <hr>
            <div class="d-flex justify-content-end gap-2">
                @can('document-categories.edit')
                    <a href="{{ route('document-categories.edit', $documentCategory) }}" class="btn btn-warning"><i class="bi bi-pencil-square"></i> Modifier</a>
                @endcan
            </div>
        </div>
    </div>
</div>

@endsection
