@extends('layouts.admin-pro')

@section('page-eyebrow','Sécurité')
@section('page-title','Historique des connexions')
@section('page-description','Consultez l\'historique des connexions des utilisateurs.')

@section('content')

<style>
    .history-page{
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
    .history-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .history-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .history-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .history-page .form-control,
    .history-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .history-page .form-control:focus,
    .history-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .history-page .btn-filter{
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
    .history-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .history-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .history-page table{
        margin:0;
    }
    .history-page thead{
        background:var(--porcelain);
    }
    .history-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .history-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .history-page tbody tr:hover{
        background:var(--porcelain);
    }
    .history-page .badge{
        font-size:.72rem;
        border-radius:999px;
        padding:5px 11px;
        font-weight:600;
    }
    .history-page .badge.bg-success{ background:#2E4F3F !important; }
    .history-page .badge.bg-danger{ background:#8C3F2C !important; }
    .history-page .badge.bg-secondary{ background:#4E5B54 !important; }
    .history-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .history-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
    .history-page code{
        color:var(--emerald);
        background:#EEF4F1;
        padding:3px 8px;
        border-radius:6px;
    }
</style>

<div class="container-fluid history-page">

    <div class="filters-card">
        <form method="GET" action="{{ route('login-histories.index') }}" class="row g-3 align-items-end">
            <div class="col-md-10">
                <label>Recherche</label>
                <input type="text" name="search" class="form-control" placeholder="Rechercher un utilisateur..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('login-histories.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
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
                        <th>ID</th>
                        <th>Utilisateur</th>
                        <th>Adresse IP</th>
                        <th>Navigateur</th>
                        <th>Système</th>
                        <th>Appareil</th>
                        <th>Connexion</th>
                        <th>Déconnexion</th>
                        <th>Durée</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $history)
                        <tr>
                            <td><strong>{{ $history->id }}</strong></td>
                            <td>
                                @if($history->user)
                                    <strong>{{ $history->user->name }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $history->user->email }}</small>
                                @else
                                    <span class="text-danger">Utilisateur supprimé</span>
                                @endif
                            </td>
                            <td><code>{{ $history->ip_address }}</code></td>
                            <td>{{ $history->browser }}</td>
                            <td>{{ $history->platform }}</td>
                            <td>{{ $history->device }}</td>
                            <td>
                                <strong>{{ optional($history->login_at)->format('d/m/Y') }}</strong>
                                <br>
                                <small class="text-muted">{{ optional($history->login_at)->format('H:i:s') }}</small>
                            </td>
                            <td>
                                @if($history->logout_at)
                                    <strong>{{ $history->logout_at->format('d/m/Y') }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $history->logout_at->format('H:i:s') }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary">{{ $history->formatted_duration }}</span>
                            </td>
                            <td>
                                @if($history->status == 'Active')
                                    <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Active</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Déconnecté</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>
                                <span class="text-muted">Aucun historique trouvé.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center p-3 flex-wrap gap-2">
            <small class="text-muted">
                Total : <strong style="color:var(--emerald);">{{ $histories->total() }}</strong> connexion(s)
            </small>
            {{ $histories->withQueryString()->links() }}
        </div>
    </div>

</div>

@endsection
