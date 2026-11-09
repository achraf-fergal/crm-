@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Sauvegardes')
@section('content')

<style>
    .backups-page{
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
    .backups-page .alert-success{
        background:#EAF3EC; border:1px solid #BFD9C6; color:var(--emerald); border-radius:10px;
    }
    .backups-page .alert-danger{
        background:#F6E4DD; border:1px solid #E5BFB1; color:var(--clay); border-radius:10px;
    }
    .backups-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden; margin-bottom:24px;
    }
    .backups-page .card-header{
        background:var(--card); border-bottom:1px solid var(--line);
        padding:18px 22px; font-weight:700; color:var(--emerald);
        display:flex; align-items:center; justify-content:space-between; gap:10px;
    }
    .backups-page .btn-run{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem;
    }
    .backups-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .backups-page .btn-add-new{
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
    .backups-page .btn-add-new:hover{ background:var(--gold-light); color:var(--emerald); }
    .backups-page .btn-download{
        background:#E4EEE6; color:var(--emerald); border:none; border-radius:8px;
        width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;
    }
    .backups-page .btn-download:hover{ background:var(--emerald); color:#fff; }
    .backups-page .btn-delete{
        background:#F6E4DD; color:var(--clay); border:none; border-radius:8px;
        width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;
    }
    .backups-page .btn-delete:hover{ background:var(--clay); color:#fff; }
    .backups-page .table thead tr{ background:#212529 !important; }
    .backups-page .table thead th{
        color:#000 !important; font-weight:700; font-size:.85rem;
        text-transform:uppercase; border-bottom:2px solid #000;
    }
    .backups-page .table tbody td{
        padding:12px; font-size:.9rem; vertical-align:middle;
        color:var(--text); border-color:var(--line);
    }
    .backups-page .table tbody tr:hover{ background:rgba(201,162,39,.06); }
    .backups-page .badge{
        font-weight:600; font-size:.74rem; padding:6px 10px;
        border-radius:999px; letter-spacing:.01em;
    }
    .backups-page .badge.bg-success{ background:#2E4F3F !important; color:#fff !important; }
    .backups-page .badge.bg-danger{ background:#8C3F2C !important; color:#fff !important; }
    .backups-page .badge.bg-warning{ background:#FBF1D9 !important; color:#8A6A14 !important; }
    .backups-page .empty-state{
        text-align:center; padding:48px 20px; color:var(--text-muted);
    }
    .backups-page .settings-link{
        color:var(--emerald); font-weight:600; text-decoration:none;
    }
    .backups-page .settings-link:hover{ text-decoration:underline; }
</style>

<div class="container-fluid backups-page">

    <div class="toolbar">
        @can('settings.view')
            <a href="{{ route('settings.index') }}#tab-backup" class="btn-add-new" style="background:var(--porcelain); color:var(--emerald); border:1px solid var(--line);">
                <i class="bi bi-gear"></i> Paramètres
            </a>
        @endcan
        @can('backups.create')
            <form method="POST" action="{{ route('backups.store') }}" onsubmit="return confirm('Confirmer le lancement d\'une sauvegarde ?');" class="d-inline">
                @csrf
                <button type="submit" class="btn-add-new" style="border:none; background:var(--gold); color:var(--emerald);">
                    <i class="bi bi-cloud-arrow-up"></i> Lancer une sauvegarde
                </button>
            </form>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-cloud-arrow-down"></i> Fichiers de sauvegarde</span>
            <span class="badge bg-warning">{{ count($backups) }} fichier(s)</span>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fichier</th>
                        <th>Date</th>
                        <th>Taille</th>
                        <th>Statut</th>
                        <th>Type</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($backups as $backup)
                        <tr>
                            <td class="font-monospace">{{ $backup['filename'] }}</td>
                            <td>{{ $backup['created_at'] ? $backup['created_at']->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $backup['size_human'] }}</td>
                            <td>
                                @if($backup['log'])
                                    <span class="badge bg-{{ $backup['log']->status === 'success' ? 'success' : ($backup['log']->status === 'failed' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($backup['log']->status) }}
                                    </span>
                                @else
                                    <span class="badge bg-warning">Inconnu</span>
                                @endif
                            </td>
                            <td>{{ $backup['log'] ? ucfirst($backup['log']->type) : '-' }}</td>
                            <td class="text-end">
                                @can('backups.download')
                                    <a href="{{ route('backups.download', $backup['filename']) }}" class="btn btn-download me-1" title="Télécharger">
                                        <i class="bi bi-download"></i>
                                    </a>
                                @endcan
                                @can('backups.delete')
                                    <form method="POST" action="{{ route('backups.destroy', $backup['filename']) }}" class="d-inline" onsubmit="return confirm('Supprimer cette sauvegarde ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-delete" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune sauvegarde disponible.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span><i class="bi bi-clock-history"></i> Historique des sauvegardes</span>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Fichier</th>
                        <th>Taille</th>
                        <th>Durée</th>
                        <th>Lancé par</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ ucfirst($log->type) }}</td>
                            <td>
                                <span class="badge bg-{{ $log->status === 'success' ? 'success' : ($log->status === 'failed' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>
                            <td class="font-monospace">{{ $log->filename ?? '-' }}</td>
                            <td>{{ $log->size ? $log->humanReadableSize() : '-' }}</td>
                            <td>{{ $log->duration ? $log->duration . 's' : '-' }}</td>
                            <td>{{ $log->creator?->name ?? 'Système' }}</td>
                            <td>{{ $log->message ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucun historique de sauvegarde.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-body border-top">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>

@endsection
