@extends('layouts.admin-pro')
@section('page-eyebrow', 'Communication')
@section('page-title', 'Messagerie interne')
@section('content')

<style>
    .conversations-page{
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

    .conversations-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .conversations-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .conversations-page .btn-add-new{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }

    .conversations-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .conversations-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .conversations-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .conversations-page .form-control,
    .conversations-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .conversations-page .form-control:focus,
    .conversations-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .conversations-page .btn-filter{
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

    .conversations-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .conversations-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .conversations-page table{
        margin:0;
    }

    .conversations-page thead{
        background:var(--porcelain);
    }

    .conversations-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .conversations-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .conversations-page tbody tr:hover{
        background:var(--porcelain);
    }

    .conversations-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .conversations-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .conversations-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .conversations-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .conversations-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .conversations-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .conversations-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

    .conversations-page .badge-unread{
        background:var(--clay);
        color:#fff;
        font-weight:700;
        font-size:.72rem;
        padding:4px 8px;
        border-radius:999px;
    }
</style>

<div class="container-fluid conversations-page">

<div class="toolbar">

    @can('messages.create')

    <a href="{{ route('conversations.create') }}"
       class="btn-add-new">

        <i class="bi bi-plus-circle"></i>
        Nouvelle conversation

    </a>

    @endcan

</div>

<div class="filters-card">

<form method="GET"
      action="{{ route('conversations.index') }}"
      class="row g-3 align-items-end">

    <div class="col-md-10">
        <label>Recherche</label>
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Rechercher une conversation, un participant ou un message..."
            value="{{ request('search') }}">
    </div>

    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn-filter flex-fill">
            <i class="bi bi-funnel"></i>
        </button>
        <a href="{{ route('conversations.index') }}" class="btn-filter flex-fill text-center">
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

    <th>Sujet</th>
    <th>Avec</th>
    <th>Dernier message</th>
    <th>Date</th>
    <th>Non lus</th>
    <th class="text-center" width="120">Actions</th>

</tr>

</thead>

<tbody>
@forelse($conversations as $conversation)

    @php
        $lastMessage = $conversation->messages->first();
        $isUnread = $conversation->unread_count > 0;
        $otherParticipants = $conversation->users->where('id', '!=', auth()->id());
    @endphp

<tr>

    <td>

        <strong>

            {{ $conversation->subject ?: 'Sans sujet' }}

        </strong>

    </td>

    <td>

        {{ $otherParticipants->pluck('name')->implode(', ') }}

    </td>

    <td>

        @if($lastMessage)

            <strong>{{ $lastMessage->sender->name }} :</strong> {{ $lastMessage->body }}

        @else

            Aucun message

        @endif

    </td>

    <td>

        {{ $lastMessage?->created_at->format('d/m/Y H:i') ?? $conversation->created_at->format('d/m/Y H:i') }}

    </td>

    <td>

        @if($isUnread)

            <span class="badge badge-unread">

                {{ $conversation->unread_count }}

            </span>

        @else

            -

        @endif

    </td>

    <td class="text-center">

        <div class="d-inline-flex gap-1">

            <a href="{{ route('conversations.show', $conversation) }}"
               class="btn btn-info btn-sm"
               title="Voir">

                <i class="bi bi-eye"></i>

            </a>

        </div>

    </td>

</tr>

@empty

<tr>

    <td colspan="6" class="text-center py-5">

        <i class="bi bi-chat-left-text fs-2 d-block mb-2"></i>

        Aucune conversation trouvée.

    </td>

</tr>
@endforelse

</tbody>

</table>

</div>

</div>

@if($conversations->hasPages())

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

    <div class="text-muted small">

        Affichage de

        <strong>{{ $conversations->firstItem() }}</strong>

        à

        <strong>{{ $conversations->lastItem() }}</strong>

        sur

        <strong>{{ $conversations->total() }}</strong>

        conversations

    </div>

    <div>

        {{ $conversations->links() }}

    </div>

</div>

@endif

</div>

@endsection
