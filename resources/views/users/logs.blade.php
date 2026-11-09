@extends('layouts.admin-pro')
@section('page-eyebrow', 'Sécurité')
@section('page-title', 'Logs d\'audit')
@section('content')

<style>
    .logs-page{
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
    .badge-success-login{
        background:#DDEFE5 !important;
        color:#1F4739 !important;
    }
    .badge-failed-login{
        background:#F8E1DC !important;
        color:#8C3F2C !important;
    }
    .badge-update{
        background:#FFF4D6 !important;
        color:#8A6A14 !important;
    }
    .badge-locked{
        background:#F5D7D7 !important;
        color:#9B2C2C !important;
    }
    .badge-logout{
        background:#EAECEA !important;
        color:#5E6A63 !important;
    }
    .badge-default{
        background:#ECECEC !important;
        color:#555 !important;
    }
    .logs-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .logs-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .logs-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .logs-page .form-control,
    .logs-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .logs-page .form-control:focus,
    .logs-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .logs-page .btn-filter{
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
    .logs-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .logs-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .logs-page table{
        margin:0;
    }
    .logs-page thead{
        background:var(--porcelain);
    }
    .logs-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .logs-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .logs-page tbody tr:hover{
        background:var(--porcelain);
    }
    .logs-page .badge{
        border-radius:999px;
        font-size:.74rem;
        padding:6px 10px;
        font-weight:600;
    }
    .logs-page .badge.bg-success{ background:#2E4F3F !important; }
    .logs-page .badge.bg-danger{ background:#8C3F2C !important; }
    .logs-page .badge.bg-secondary{ background:#5E6A63 !important; }
    .logs-page .progress{
        height:18px;
        border-radius:999px;
        background:#ECECEC;
    }
    .logs-page .progress-bar{
        font-size:.70rem;
        font-weight:600;
    }
    .logs-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .logs-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid logs-page">

    <div class="filters-card">
        <form method="GET" action="{{ route('users.logs') }}" class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label>Type d'action</label>
                <select name="action" class="form-select">
                    <option value="">Toutes les actions</option>
                    @foreach($actions as $key => $label)
                        <option value="{{ $key }}" @selected(request('action') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3">
                <label>Du</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-lg-3">
                <label>Au</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('users.logs') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="card-body table-responsive p-0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date / Heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Adresse IP</th>
                        <th>Risque</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>
                                <strong>{{ $log->created_at->format('d/m/Y') }}</strong>
                                <br>
                                <small class="text-muted">{{ $log->created_at->format('H:i:s') }}</small>
                            </td>
                            <td>
                                @if($log->user)
                                    <a href="{{ route('users.show', $log->user->id) }}" class="text-decoration-none fw-bold" style="color:var(--emerald);">
                                        {{ $log->user->name }}
                                    </a>
                                    <br>
                                    <small class="text-muted">{{ $log->user->email }}</small>
                                @else
                                    <span class="text-muted">{{ $log->email ?? '-' }}</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $actionClass = match(strtolower($log->action)){
                                        'login_success',
                                        'mfa_login_success' => 'badge-success-login',
                                        'login_failed',
                                        'mfa_login_failed' => 'badge-failed-login',
                                        'password_changed',
                                        'role_changed' => 'badge-update',
                                        'account_locked' => 'badge-locked',
                                        'logout' => 'badge-logout',
                                        default => 'badge-default',
                                    };
                                @endphp
                                <span class="badge {{ $actionClass }}">{{ $log->action }}</span>
                                @if($log->reason)
                                    <br>
                                    <small class="text-muted">{{ $log->reason }}</small>
                                @endif
                            </td>
                            <td><code>{{ $log->ip_address ?? '-' }}</code></td>
                            <td style="min-width:120px;">
                                @php
                                    $riskColor = match(true){
                                        $log->risk_score >= 70 => 'bg-danger',
                                        $log->risk_score >= 40 => 'bg-warning',
                                        default => 'bg-success',
                                    };
                                @endphp
                                <div class="progress">
                                    <div class="progress-bar {{ $riskColor }}" role="progressbar" style="width: {{ $log->risk_score }}%;">
                                        {{ $log->risk_score }}%
                                    </div>
                                </div>
                            </td>
                            <td style="max-width:260px;">
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit(json_encode($log->details), 80) }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Aucun événement trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Total : <strong style="color:var(--emerald);">{{ $logs->total() }}</strong> événement(s)
            </small>
            {{ $logs->withQueryString()->links() }}
        </div>
    </div>

</div>
@endsection
