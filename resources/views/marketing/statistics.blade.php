@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Statistiques marketing')
@section('content')

<style>
    .marketing-stats-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .marketing-stats-page .kpi-card{
        background:var(--card); border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); padding:20px;
    }
    .marketing-stats-page .kpi-label{
        font-size:.75rem; font-weight:700; text-transform:uppercase;
        letter-spacing:.05em; color:var(--text-muted);
    }
    .marketing-stats-page .kpi-value{
        font-size:1.8rem; font-weight:800; color:var(--emerald); margin-top:6px;
    }
    .marketing-stats-page .kpi-unit{
        font-size:.85rem; color:var(--text-muted); font-weight:600;
    }
    .marketing-stats-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .marketing-stats-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .marketing-stats-page .form-control,
    .marketing-stats-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .marketing-stats-page .form-control:focus,
    .marketing-stats-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .marketing-stats-page .btn-filter{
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
    .marketing-stats-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .marketing-stats-page .section-card{
        background:var(--card); border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .marketing-stats-page .section-header{
        background:var(--porcelain); border-bottom:1px solid var(--line);
        padding:14px 20px; font-weight:700; color:var(--emerald);
    }
    .marketing-stats-page .table thead tr{ background:#212529 !important; }
    .marketing-stats-page .table thead th{
        color:#000 !important; font-weight:700; font-size:.85rem;
        text-transform:uppercase; border-bottom:2px solid #000;
    }
    .marketing-stats-page .table tbody td{
        padding:12px; font-size:.9rem; vertical-align:middle;
        color:var(--text); border-color:var(--line);
    }
    .marketing-stats-page .table tbody tr:hover{ background:rgba(201,162,39,.06); }
    .marketing-stats-page .progress{ height:22px; border-radius:999px; background:#E8E8E4; }
    .marketing-stats-page .progress-bar{ background:var(--emerald); border-radius:999px; }
    .marketing-stats-page .funnel-step{
        display:flex; align-items:center; gap:14px; padding:14px 0;
        border-bottom:1px solid var(--line);
    }
    .marketing-stats-page .funnel-step:last-child{ border-bottom:none; }
    .marketing-stats-page .funnel-icon{
        width:42px; height:42px; border-radius:10px; background:var(--porcelain);
        display:flex; align-items:center; justify-content:center; color:var(--emerald);
        font-size:1.2rem;
    }
    .marketing-stats-page .funnel-value{
        font-size:1.4rem; font-weight:800; color:var(--emerald);
    }
    .marketing-stats-page .funnel-label{
        font-size:.85rem; color:var(--text-muted); font-weight:600;
    }
</style>

<div class="container-fluid marketing-stats-page">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span style="font-family:'Space Mono',monospace; font-size:.68rem; letter-spacing:.1em; text-transform:uppercase; color:var(--clay);">
                Marketing
            </span>
        </div>
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('marketing.statistics') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label>Période début</label>
                <input type="date" name="period_start" class="form-control" value="{{ $periodStart?->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label>Période fin</label>
                <input type="date" name="period_end" class="form-control" value="{{ $periodEnd?->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label>Campagne</label>
                <select name="campaign_id" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($campaigns as $campaign)
                        <option value="{{ $campaign->id }}" {{ $campaignId == $campaign->id ? 'selected' : '' }}>
                            {{ $campaign->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Source</label>
                <select name="source_id" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($sources as $source)
                        <option value="{{ $source->id }}" {{ $sourceId == $source->id ? 'selected' : '' }}>
                            {{ $source->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('marketing.statistics') }}" class="btn-filter flex-fill text-center"><i class="bi bi-x-circle"></i></a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Campagnes actives</div>
                <div class="kpi-value">{{ $activeCampaigns }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Prospects générés</div>
                <div class="kpi-value">{{ $totalProspects }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Visites</div>
                <div class="kpi-value">{{ $totalVisits }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Transactions</div>
                <div class="kpi-value">{{ $totalTransactions }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Ventes</div>
                <div class="kpi-value">{{ $totalSales }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Budget total</div>
                <div class="kpi-value">{{ number_format($totalBudget, 2, ',', ' ') }} <span class="kpi-unit">MAD</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Taux de conversion</div>
                <div class="kpi-value">{{ $conversionRate }} <span class="kpi-unit">%</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Coût / prospect</div>
                <div class="kpi-value">{{ number_format($costPerProspect, 2, ',', ' ') }} <span class="kpi-unit">MAD</span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="kpi-card">
                <div class="kpi-label">Coût / vente</div>
                <div class="kpi-value">{{ number_format($costPerSale, 2, ',', ' ') }} <span class="kpi-unit">MAD</span></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="section-card h-100">
                <div class="section-header">
                    <i class="bi bi-funnel"></i> Conversion : Prospects → Ventes
                </div>
                <div class="card-body p-4">
                    <div class="funnel-step">
                        <div class="funnel-icon"><i class="ri-user-add-line"></i></div>
                        <div>
                            <div class="funnel-value">{{ $totalProspects }}</div>
                            <div class="funnel-label">Prospects</div>
                        </div>
                    </div>
                    <div class="funnel-step">
                        <div class="funnel-icon"><i class="ri-calendar-event-line"></i></div>
                        <div>
                            <div class="funnel-value">{{ $totalVisits }}</div>
                            <div class="funnel-label">Visites</div>
                        </div>
                    </div>
                    <div class="funnel-step">
                        <div class="funnel-icon"><i class="ri-exchange-dollar-line"></i></div>
                        <div>
                            <div class="funnel-value">{{ $totalTransactions }}</div>
                            <div class="funnel-label">Transactions</div>
                        </div>
                    </div>
                    <div class="funnel-step">
                        <div class="funnel-icon"><i class="ri-checkbox-circle-line"></i></div>
                        <div>
                            <div class="funnel-value">{{ $totalSales }}</div>
                            <div class="funnel-label">Ventes</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="section-card h-100">
                <div class="section-header">
                    <i class="bi bi-bar-chart-line"></i> Prospects par source
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Source</th>
                                <th>Prospects</th>
                                <th width="50%">Répartition</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($prospectsBySource as $source)
                                @php
                                    $max = $prospectsBySource->max('prospects_count') ?: 1;
                                    $percent = $max > 0 ? round(($source->prospects_count / $max) * 100, 2) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <span class="source-dot" style="background:{{ $source->color ?? '#6B756E' }}"></span>
                                        {{ $source->name }}
                                    </td>
                                    <td>{{ $source->prospects_count }}</td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar" style="width:{{ $percent }}%"></div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Aucune donnée.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="section-card">
                <div class="section-header">
                    <i class="bi bi-graph-up"></i> Prospects par campagne
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Campagne</th>
                                <th>Statut</th>
                                <th>Budget</th>
                                <th>Prospects</th>
                                <th>Coût / prospect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($prospectsByCampaign as $campaign)
                                <tr>
                                    <td>{{ $campaign->name }}</td>
                                    <td>
                                        <span class="badge bg-{{ \App\Models\Campaign::make(['status' => $campaign->status])->status_color }}">
                                            {{ \App\Models\Campaign::$statuses[$campaign->status] ?? $campaign->status }}
                                        </span>
                                    </td>
                                    <td>{{ number_format($campaign->total_budget, 2, ',', ' ') }} MAD</td>
                                    <td>{{ $campaign->prospects_count }}</td>
                                    <td>{{ number_format($campaign->cost_per_prospect, 2, ',', ' ') }} MAD</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Aucune donnée.</td>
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
