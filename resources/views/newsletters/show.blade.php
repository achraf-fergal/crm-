@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Détail de la newsletter')
@section('content')

<style>
    .newsletter-show-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .newsletter-show-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .newsletter-show-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .newsletter-show-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .newsletter-show-page .card-header{
        background:var(--porcelain); border-bottom:1px solid var(--line);
        padding:16px 24px; font-weight:700; color:var(--emerald);
    }
    .newsletter-show-page .card-body{ padding:24px; }
    .newsletter-show-page .detail-row{ display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--line); }
    .newsletter-show-page .detail-row:last-child{ border-bottom:none; }
    .newsletter-show-page .detail-label{ color:var(--text-muted); font-weight:600; font-size:.85rem; }
    .newsletter-show-page .detail-value{ color:var(--text); font-weight:500; }
    .newsletter-show-page .content-preview{
        background:var(--porcelain); border-radius:10px; padding:20px;
        border:1px solid var(--line); min-height:200px;
    }
</style>

<div class="container-fluid newsletter-show-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('newsletters.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
        <div class="d-flex gap-2">
            @can('newsletters.preview')
                <a href="{{ route('newsletters.preview', $newsletter) }}" class="btn btn-info btn-sm">
                    <i class="bi bi-eye-slash"></i> Prévisualiser
                </a>
            @endcan
            @can('newsletters.edit')
                @if($newsletter->canBeEdited())
                    <a href="{{ route('newsletters.edit', $newsletter) }}" class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil"></i> Modifier
                    </a>
                @endif
            @endcan
            @can('newsletters.send')
                @if($newsletter->canBeSent())
                    <form action="{{ route('newsletters.send', $newsletter) }}" method="POST" class="d-inline" onsubmit="return confirm('Envoyer cette newsletter maintenant ?')">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-send"></i> Envoyer
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">{{ $newsletter->name }}</div>
                <div class="card-body">
                    <div class="detail-row">
                        <span class="detail-label">Objet</span>
                        <span class="detail-value">{{ $newsletter->subject }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Statut</span>
                        <span class="detail-value">
                            <span class="badge bg-{{ $newsletter->status_color }}">{{ $newsletter->status_label }}</span>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Créée par</span>
                        <span class="detail-value">{{ $newsletter->creator?->name ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date de création</span>
                        <span class="detail-value">{{ $newsletter->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($newsletter->scheduled_at)
                        <div class="detail-row">
                            <span class="detail-label">Programmée le</span>
                            <span class="detail-value">{{ $newsletter->scheduled_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                    @if($newsletter->sent_at)
                        <div class="detail-row">
                            <span class="detail-label">Envoyée le</span>
                            <span class="detail-value">{{ $newsletter->sent_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">Contenu</div>
                <div class="card-body">
                    <div class="content-preview">
                        {!! nl2br(e($newsletter->content)) !!}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Filtres appliqués</div>
                <div class="card-body">
                    <div class="detail-row">
                        <span class="detail-label">Audience</span>
                        <span class="detail-value">
                            @php
                                $audienceLabels = [
                                    'all' => 'Tous',
                                    'prospects' => 'Prospects',
                                    'clients' => 'Clients',
                                    'interested_apartment' => 'Appartements',
                                    'interested_villa' => 'Villas',
                                    'budget_above_2m' => 'Budget > 2 MDH',
                                ];
                            @endphp
                            {{ $audienceLabels[$newsletter->filters['audience'] ?? 'all'] ?? 'Tous' }}
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Statut</span>
                        <span class="detail-value">{{ ($newsletter->filters['status'] ?? false) ? ucfirst($newsletter->filters['status']) : 'Tous' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Type de bien</span>
                        <span class="detail-value">{{ $newsletter->filters['property_type_id'] ?? 'Tous' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Campagne</span>
                        <span class="detail-value">{{ $newsletter->filters['campaign_id'] ?? 'Toutes' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Source</span>
                        <span class="detail-value">{{ $newsletter->filters['source_id'] ?? 'Toutes' }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Historique d'envoi</div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Destinataire</th>
                                <th>Statut</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($newsletter->logs as $log)
                                <tr>
                                    <td>{{ $log->recipient_email }}</td>
                                    <td>
                                        @if($log->status == 'sent')
                                            <span class="badge bg-success">Envoyé</span>
                                        @elseif($log->status == 'failed')
                                            <span class="badge bg-danger" title="{{ $log->error_message }}">Échec</span>
                                        @else
                                            <span class="badge bg-warning">En attente</span>
                                        @endif
                                    </td>
                                    <td>{{ $log->sent_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Aucun envoi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection
