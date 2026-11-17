@extends('layouts.admin-pro')

@section('page-eyebrow', 'CRM')
@section('page-title', 'Demandes du portail public')

@php
function statusColor($status): string {
    return match ($status) {
        'new' => '#2563EB',
        'assigned' => '#0D6EFD',
        'contacted' => '#7C3AED',
        'in_progress' => '#D97706',
        'reschedule_requested' => '#F59E0B',
        'converted' => '#059669',
        'processed' => '#10B981',
        'cancelled' => '#DC2626',
        default => '#64748B',
    };
}

function typeIcon($type): string {
    return match ($type) {
        'contact' => 'ri-mail-line',
        'visit' => 'ri-calendar-check-line',
        'info_project' => 'ri-building-line',
        'info_property' => 'ri-home-line',
        'purchase' => 'ri-home-heart-line',
        'reservation' => 'ri-bookmark-line',
        default => 'ri-question-line',
    };
}
@endphp

@section('content')

<style>
    .inquiries-page{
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
    .inquiries-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .inquiries-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .inquiries-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .inquiries-page .form-control,
    .inquiries-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .inquiries-page .form-control:focus,
    .inquiries-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .inquiries-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
    }
    .inquiries-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .inquiries-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .inquiries-page table{
        margin:0;
    }
    .inquiries-page thead{
        background:var(--porcelain);
    }
    .inquiries-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .inquiries-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .inquiries-page tbody tr:hover{
        background:var(--porcelain);
    }
    .inquiries-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .inquiries-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .inquiries-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .inquiries-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .inquiries-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
    .inquiries-page .mono{
        font-family:'JetBrains Mono', monospace;
    }
</style>

<div class="container-fluid inquiries-page">

    <div class="filters-card">
        <form method="GET" action="{{ route('inquiries.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label>Recherche</label>
                <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="Réf, nom, téléphone, sujet...">
            </div>
            <div class="col-md-2">
                <label>Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ $status == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Type</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" {{ $type == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Affecté à</label>
                <select name="assigned_to" class="form-select">
                    <option value="">Tous</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $assigned == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('inquiries.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Type</th>
                        <th>Prospect</th>
                        <th>Téléphone</th>
                        <th>Projet / Bien</th>
                        <th>Commercial</th>
                        <th>Statut</th>
                        <th>Créé le</th>
                        <th class="text-center" width="100">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inquiry)
                        <tr>
                            <td>
                                <div class="fw-medium mono small">{{ $inquiry->reference }}</div>
                                <div class="small text-muted">{{ Str::limit($inquiry->subject, 35) }}</div>
                            </td>
                            <td>
                                <span class="badge d-inline-flex align-items-center gap-1" style="background:{{ statusColor($inquiry->status) }}15; color:{{ statusColor($inquiry->status) }};">
                                    <i class="{{ typeIcon($inquiry->inquiry_type) }}"></i>
                                    {{ $types[$inquiry->inquiry_type] ?? $inquiry->inquiry_type }}
                                </span>
                            </td>
                            <td>
                                @if($inquiry->client)
                                    <div class="fw-medium">{{ $inquiry->client->full_name }}</div>
                                    <div class="small text-muted">{{ $inquiry->client->email }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                {{ $inquiry->client?->phone ?? '—' }}
                            </td>
                            <td>
                                @if($inquiry->property)
                                    <div class="fw-medium small">{{ Str::limit($inquiry->property->title, 35) }}</div>
                                    <div class="small text-muted">Bien</div>
                                @elseif($inquiry->project)
                                    <div class="fw-medium small">{{ Str::limit($inquiry->project->label, 35) }}</div>
                                    <div class="small text-muted">Projet</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($inquiry->assignedTo)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white small" style="width:28px;height:28px;background:var(--emerald);">
                                            {{ substr($inquiry->assignedTo->name, 0, 1) }}
                                        </div>
                                        <span class="small">{{ $inquiry->assignedTo->name }}</span>
                                    </div>
                                @else
                                    <span class="badge bg-light text-muted border">Non assigné</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background:{{ statusColor($inquiry->status) }}20; color:{{ statusColor($inquiry->status) }};">
                                    {{ $statuses[$inquiry->status] ?? $inquiry->status }}
                                </span>
                            </td>
                            <td class="small text-muted text-nowrap">
                                {{ $inquiry->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('inquiries.show', $inquiry) }}" class="btn btn-info btn-sm" title="Voir">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune demande pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($inquiries->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $inquiries->firstItem() }}</strong> à <strong>{{ $inquiries->lastItem() }}</strong> sur <strong>{{ $inquiries->total() }}</strong> demandes
            </div>
            <div>
                {{ $inquiries->links() }}
            </div>
        </div>
    @endif

</div>
@endsection
