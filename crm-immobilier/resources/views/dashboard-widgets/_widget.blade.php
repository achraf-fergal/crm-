@if($widget['type'] === 'kpi')
    <div class="col-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100 dashboard-kpi" style="border-radius:var(--radius-lg); background:var(--surface);">
            <div class="card-body">
                @if($widget['metric'] === 'clients_activity')
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="dashboard-kpi-icon flex-shrink-0" style="color:{{ $widget['color'] }}; background:{{ $widget['color'] }}15;">
                            <i class="{{ $widget['icon'] }} fs-4"></i>
                        </div>
                        <div class="min-width-0">
                            <div class="text-muted small dashboard-kpi-label">{{ $widget['title'] }}</div>
                        </div>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="h5 mb-0 fw-bold text-dark">{{ number_format($widget['data']['active'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="small text-success"><i class="ri-checkbox-blank-circle-fill" style="font-size:8px;"></i> Actifs</div>
                        </div>
                        <div class="col-4">
                            <div class="h5 mb-0 fw-bold text-dark">{{ number_format($widget['data']['inactive'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="small text-muted"><i class="ri-checkbox-blank-circle-fill" style="font-size:8px;"></i> Inactifs</div>
                        </div>
                        <div class="col-4">
                            <div class="h5 mb-0 fw-bold text-dark">{{ number_format($widget['data']['total'] ?? 0, 0, ',', ' ') }}</div>
                            <div class="small text-muted">Total</div>
                        </div>
                    </div>
                @else
                    <div class="d-flex align-items-center gap-3">
                        <div class="dashboard-kpi-icon flex-shrink-0" style="color:{{ $widget['color'] }}; background:{{ $widget['color'] }}15;">
                            <i class="{{ $widget['icon'] }} fs-4"></i>
                        </div>
                        <div class="min-width-0">
                            <div class="text-muted small dashboard-kpi-label">{{ $widget['title'] }}</div>
                            <div class="h4 mb-0 fw-bold text-dark">
                                @if(str_contains($widget['metric'], 'revenue'))
                                    {{ format_money($widget['data']['value'], 0) }}
                                @else
                                    {{ number_format($widget['data']['value'], 0, ',', ' ') }}
                                @endif
                            </div>
                            @if(($widget['data']['trend'] ?? null) !== null && $widget['data']['trend'] !== 0)
                                <div class="small dashboard-kpi-trend text-success">
                                    <i class="ri-arrow-up-line"></i>
                                    @if(str_contains($widget['metric'], 'revenue'))
                                        +{{ format_money($widget['data']['trend'], 0) }}
                                    @else
                                        +{{ number_format($widget['data']['trend'], 0, ',', ' ') }}
                                    @endif
                                    {{ $widget['data']['trend_label'] }}
                                </div>
                            @elseif(($widget['data']['trend'] ?? null) !== null)
                                <div class="small dashboard-kpi-trend text-muted">— {{ $widget['data']['trend_label'] }}</div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@elseif(in_array($widget['type'], ['bar_chart', 'line_chart', 'doughnut_chart']))
    <div class="col-lg-6 mb-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
            <div class="card-body">
                <h6 class="card-title mb-3">{{ $widget['title'] }}</h6>
                <div class="chart-widget-container">
                    <canvas id="chart-widget-{{ $widget['id'] }}"></canvas>
                </div>
            </div>
        </div>
    </div>
@elseif($widget['type'] === 'table')
    <div class="col-lg-6 mb-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
            <div class="card-body">
                <h6 class="card-title mb-3">{{ $widget['title'] }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 table-hover">
                        <thead class="table-light">
                            <tr>
                                @foreach($widget['data']['headers'] as $header)
                                    <th>{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($widget['data']['rows'] as $row)
                                <tr>
                                    @foreach($row as $cell)
                                        <td>{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($widget['data']['headers']) }}" class="text-center text-muted py-3">Aucune donnée.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@elseif($widget['type'] === 'list')
    <div class="col-lg-6 mb-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg); background:var(--surface);">
            <div class="card-body">
                <h6 class="card-title mb-3">{{ $widget['title'] }}</h6>
                <ul class="list-group list-group-flush">
                    @forelse($widget['data']['items'] as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span>{{ $item['label'] ?? $item }}</span>
                            @if(isset($item['value']))
                                <span class="badge bg-primary rounded-pill">{{ $item['value'] }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted px-0">Aucune donnée.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endif

<style>
    .chart-widget-container {
        height: 240px;
        position: relative;
    }
    .chart-widget-container canvas {
        width: 100% !important;
        height: 100% !important;
    }
</style>
