@extends('layouts.admin-pro')

@section('page-eyebrow', 'Communication')
@section('page-title', 'Notes internes')

@section('content')

<style>
    .notes-page{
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

    .notes-page .page-header{
        margin-bottom:22px;
    }

    .notes-page .page-header h1{
        font-size:1.5rem;
        font-weight:700;
        color:var(--emerald);
        margin:0;
    }

    .notes-page .page-header p{
        color:var(--text-muted);
        font-size:.9rem;
        margin:0;
    }

    .notes-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .notes-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .notes-page .form-control,
    .notes-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .notes-page .form-control:focus,
    .notes-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .notes-page .btn-filter{
        background:var(--emerald);
        border:none;
        color:#fff;
        border-radius:10px;
        font-weight:600;
        font-size:.87rem;
        padding:10px 18px;
    }

    .notes-page .btn-filter:hover{
        background:var(--emerald-2);
        color:#fff;
    }

    .notes-page .btn-clear{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.87rem;
        padding:10px 16px;
        background:#fff;
        font-weight:600;
    }

    .notes-page .btn-clear:hover{
        border-color:var(--clay);
        color:var(--clay);
    }

    .notes-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .notes-page .table{
        margin-bottom:0;
    }

    .notes-page .table thead{
        background:#f3f4f6;
    }

    .notes-page .table thead th{
        color:#000;
        font-weight:700;
        font-size:.82rem;
        text-transform:uppercase;
        border:none;
        border-bottom:2px solid var(--gold);
        padding:14px;
    }

    .notes-page .table tbody td{
        padding:13px;
        color:var(--text);
        vertical-align:middle;
        border-color:var(--line);
    }

    .notes-page .table tbody tr:hover{
        background:rgba(201,162,39,.06);
    }

    .notes-page .btn-danger{
        border:none;
        border-radius:8px;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0;
        background:#F6E4DD;
        color:var(--clay);
    }

    .notes-page .btn-danger:hover{
        background:var(--clay);
        color:#fff;
    }

    .notes-page .badge-dossier{
        background:#F3F4F6;
        color:var(--text);
        border:1px solid var(--line);
        border-radius:999px;
        padding:6px 12px;
        font-size:.8rem;
        font-weight:500;
    }
</style>

<div class="container-fluid notes-page">

    <div class="page-header">
        <h1>Notes internes</h1>
        <p>Historique des annotations sur les dossiers métier.</p>
    </div>

    <div class="filters-card">
        <form action="{{ route('notes.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label>Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="ri-search-line"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Rechercher dans les notes..." value="{{ $search }}">
                </div>
            </div>
            <div class="col-md-3">
                <label>Type de dossier</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    <option value="client" {{ $type == 'client' ? 'selected' : '' }}>Client</option>
                    <option value="property" {{ $type == 'property' ? 'selected' : '' }}>Bien</option>
                    <option value="inquiry" {{ $type == 'inquiry' ? 'selected' : '' }}>Demande</option>
                    <option value="appointment" {{ $type == 'appointment' ? 'selected' : '' }}>RDV</option>
                    <option value="transaction" {{ $type == 'transaction' ? 'selected' : '' }}>Transaction</option>
                </select>
            </div>
            <div class="col-md-3">
                <label>Auteur</label>
                <select name="author_id" class="form-select">
                    <option value="">Tous</option>
                    @foreach($authors as $author)
                        <option value="{{ $author->id }}" {{ (string) $authorId === (string) $author->id ? 'selected' : '' }}>
                            {{ $author->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('notes.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Auteur</th>
                        <th>Dossier</th>
                        <th>Note</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notes as $note)
                        <tr>
                            <td class="text-nowrap">{{ $note->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $note->user->name }}</td>
                            <td>
                                @php
                                    $noteable = $note->noteable;
                                    $label = match ($note->noteable_type) {
                                        App\Models\Client::class => 'Client : '.($noteable?->full_name ?? '—'),
                                        App\Models\Property::class => 'Bien : '.($noteable?->reference ?? '—'),
                                        App\Models\Inquiry::class => 'Demande : '.($noteable?->reference ?? '—'),
                                        App\Models\Appointment::class => 'RDV : '.($noteable?->reference ?? '—'),
                                        App\Models\Transaction::class => 'Transaction : '.($noteable?->reference ?? '—'),
                                        default => 'Dossier',
                                    };
                                    $route = match ($note->noteable_type) {
                                        App\Models\Client::class => $noteable ? route('clients.show', $noteable) : '#',
                                        App\Models\Property::class => $noteable ? route('properties.show', $noteable) : '#',
                                        App\Models\Inquiry::class => $noteable ? route('inquiries.show', $noteable) : '#',
                                        App\Models\Appointment::class => $noteable ? route('appointments.show', $noteable) : '#',
                                        App\Models\Transaction::class => $noteable ? route('transactions.show', $noteable) : '#',
                                        default => '#',
                                    };
                                @endphp
                                <a href="{{ $route }}" class="text-decoration-none">
                                    <span class="badge-dossier">{{ $label }}</span>
                                </a>
                            </td>
                            <td style="white-space:pre-wrap;">{{ Str::limit($note->content, 120) }}</td>
                            <td class="text-end">
                                @can('notes.delete')
                                    <form action="{{ route('notes.destroy', $note) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette note ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Supprimer">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">Aucune note interne trouvée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end p-3">
            {{ $notes->links() }}
        </div>
    </div>

</div>
@endsection
