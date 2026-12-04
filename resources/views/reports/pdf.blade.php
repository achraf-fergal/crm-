<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport CRM Immobilier</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 18px; color: #2563EB; margin-bottom: 5px; }
        h2 { font-size: 14px; color: #0F172A; margin-top: 20px; border-bottom: 1px solid #E2E8F0; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #F1F5F9; text-align: left; padding: 6px; font-weight: 600; border: 1px solid #CBD5E1; }
        td { padding: 6px; border: 1px solid #CBD5E1; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .meta { color: #64748B; margin-bottom: 15px; }
        .kpi-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .kpi-box { border: 1px solid #E2E8F0; padding: 10px; width: 30%; border-radius: 6px; }
        .kpi-label { font-size: 10px; color: #64748B; text-transform: uppercase; }
        .kpi-value { font-size: 16px; font-weight: 700; color: #0F172A; margin-top: 4px; }
    </style>
</head>
<body>
    <h1>Rapport CRM Immobilier</h1>
    <div class="meta">
        Généré le {{ now()->format('d/m/Y H:i') }}<br>
        Période : {{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Début' }} — {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : 'Aujourd\'hui' }}
    </div>

    <h2>Indicateurs</h2>
    <div class="kpi-grid">
        <div class="kpi-box">
            <div class="kpi-label">Clients</div>
            <div class="kpi-value">{{ number_format($kpis['total_clients'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Prospects</div>
            <div class="kpi-value">{{ number_format($kpis['total_prospects'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Biens disponibles</div>
            <div class="kpi-value">{{ number_format($kpis['available_properties'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Transactions</div>
            <div class="kpi-value">{{ number_format($kpis['total_transactions'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Ventes</div>
            <div class="kpi-value">{{ number_format($kpis['total_sales'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Chiffre d'affaires</div>
            <div class="kpi-value">{{ number_format($kpis['revenue'], 0, ',', ' ') }} DH</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Rendez-vous</div>
            <div class="kpi-value">{{ number_format($kpis['total_appointments'], 0, ',', ' ') }}</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-label">Taux de conversion</div>
            <div class="kpi-value">{{ number_format($kpis['conversion_rate'], 2, ',', ' ') }}%</div>
        </div>
    </div>

    <h2>Top commerciaux</h2>
    <table>
        <thead>
            <tr>
                <th>Commercial</th>
                <th class="text-center">Transactions</th>
                <th class="text-center">Signées</th>
                <th class="text-center">Perdues</th>
                <th class="text-center">Ventes</th>
                <th class="text-right">CA</th>
            </tr>
        </thead>
        <tbody>
            @forelse($topCommercials as $row)
            <tr>
                <td>{{ $row->name }}</td>
                <td class="text-center">{{ number_format($row->total_transactions, 0, ',', ' ') }}</td>
                <td class="text-center">{{ number_format($row->signed_transactions, 0, ',', ' ') }}</td>
                <td class="text-center">{{ number_format($row->lost_transactions, 0, ',', ' ') }}</td>
                <td class="text-center">{{ number_format($row->sales_count, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($row->revenue, 0, ',', ' ') }} DH</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">Aucune donnée</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Statistiques des biens</h2>
    <table>
        <thead>
            <tr>
                <th>Type de bien</th>
                <th class="text-center">Disponibles</th>
                <th class="text-center">Réservés</th>
                <th class="text-center">Vendus</th>
            </tr>
        </thead>
        <tbody>
            @php $hasPropertyData = false; @endphp
            @foreach($propertyStats as $row)
                @if($row->available > 0 || $row->reserved > 0 || $row->sold > 0)
                    @php $hasPropertyData = true; @endphp
                    <tr>
                        <td>{{ $row->type }}</td>
                        <td class="text-center">{{ number_format($row->available, 0, ',', ' ') }}</td>
                        <td class="text-center">{{ number_format($row->reserved, 0, ',', ' ') }}</td>
                        <td class="text-center">{{ number_format($row->sold, 0, ',', ' ') }}</td>
                    </tr>
                @endif
            @endforeach
            @if(!$hasPropertyData)
                <tr><td colspan="4" class="text-center">Aucune donnée disponible.</td></tr>
            @endif
        </tbody>
    </table>

    <h2>Statistiques des transactions</h2>
    <table>
        <thead>
            <tr>
                <th>Statut</th>
                <th class="text-center">Nombre</th>
                <th class="text-right">Montant total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactionStats as $row)
            <tr>
                <td>{{ $row->status }}</td>
                <td class="text-center">{{ number_format($row->count, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($row->total_amount, 0, ',', ' ') }} DH</td>
            </tr>
            @empty
            <tr><td colspan="3" class="text-center">Aucune donnée</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Ventes par mois</h2>
    <table>
        <thead>
            <tr>
                <th>Mois</th>
                <th class="text-center">Nombre de ventes</th>
                <th class="text-right">CA</th>
            </tr>
        </thead>
        <tbody>
            @foreach($salesByMonth['labels'] as $index => $label)
            <tr>
                <td>{{ $label }}</td>
                <td class="text-center">{{ number_format($salesByMonth['counts'][$index] ?? 0, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($salesByMonth['amounts'][$index] ?? 0, 0, ',', ' ') }} DH</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
