@extends('layouts.admin-pro')

@section('page-eyebrow', 'Gestion documentaire')
@section('page-title', 'Détail du document')

@section('content')

<style>
    .document-show{ --emerald:#1F4739; --emerald-2:#2A5C4A; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C; --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE; --porcelain:#F6F6F3; --card:#FFFFFF; }
    .document-show .card{ border:1px solid var(--line); border-radius:14px; border-left:3px solid var(--gold); }
    .document-show .meta-label{ font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:var(--text-muted); }
    .document-show .meta-value{ font-weight:600; color:var(--text); }
    .document-show .btn-download{ background:var(--emerald); color:#fff; border:none; border-radius:999px; padding:10px 22px; font-weight:600; }
    .document-show .btn-download:hover{ background:var(--emerald-2); color:#fff; }
    .document-show .btn-edit{ background:var(--gold); color:var(--emerald); border:none; border-radius:999px; padding:10px 22px; font-weight:700; }
    .document-show .btn-edit:hover{ background:var(--gold-light); }
    .document-show .btn-back{ color:#6B756E; font-weight:600; text-decoration:none; }
    .document-show .btn-back:hover{ color:var(--emerald); }
</style>

<div class="container-fluid document-show">
    <div class="mb-3">
        <a href="{{ route('documents.index') }}" class="btn-back"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <span class="meta-label">Référence</span>
                            <h4 class="mb-1" style="color:var(--emerald); font-family:'Space Grotesk',sans-serif;">{{ $document->reference }}</h4>
                        </div>
                        @if($document->category)
                            <span class="badge" style="background:var(--emerald); color:#fff; border-radius:999px; padding:8px 14px;">
                                {{ $document->category->name }}
                            </span>
                        @endif
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Titre</div>
                                <div class="meta-value">{{ $document->title }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Nom du fichier</div>
                                <div class="meta-value">{{ $document->original_name }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Type de fichier</div>
                                <div class="meta-value">{{ $document->mime_type ?: 'Non détecté' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Taille</div>
                                <div class="meta-value">{{ $document->humanReadableSize() }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Parent</div>
                                <div class="meta-value">
                                    @php
                                        $parentType = match($document->documentable_type) {
                                            'App\\Models\\Client' => 'Client',
                                            'App\\Models\\Property' => 'Bien',
                                            'App\\Models\\Transaction' => 'Transaction',
                                            'App\\Models\\Appointment' => 'Rendez-vous',
                                            default => 'Élément',
                                        };
                                    @endphp
                                    {{ $parentType }} #{{ $document->documentable_id }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3" style="background:var(--porcelain);">
                                <div class="meta-label">Ajouté par</div>
                                <div class="meta-value">{{ $document->uploader?->name ?? 'Inconnu' }}</div>
                            </div>
                        </div>
                    </div>

                    @if($document->notes)
                        <div class="mb-4">
                            <div class="meta-label mb-1">Notes</div>
                            <div class="p-3 rounded-3" style="background:var(--porcelain); white-space:pre-wrap;">{{ $document->notes }}</div>
                        </div>
                    @endif

                    <div class="d-flex gap-2">
                        @can('documents.edit')
                            <a href="{{ route('documents.edit', $document) }}" class="btn btn-edit"><i class="bi bi-pencil-square"></i> Modifier</a>
                        @endcan
                        @can('documents.view')
                            <a href="{{ route('documents.download', $document) }}" class="btn btn-download"><i class="bi bi-download"></i> Télécharger</a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <div class="meta-label mb-2">Informations système</div>
                    <ul class="list-unstyled mb-0" style="font-size:.9rem; color:var(--text);">
                        <li class="mb-2"><strong>ID :</strong> {{ $document->id }}</li>
                        <li class="mb-2"><strong>Créé le :</strong> {{ $document->created_at->format('d/m/Y H:i') }}</li>
                        <li class="mb-2"><strong>Modifié le :</strong> {{ $document->updated_at->format('d/m/Y H:i') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
