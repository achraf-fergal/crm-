<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport clients actifs / inactifs</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 18px; color: #1F4739; margin-bottom: 8px; }
        h2 { font-size: 14px; color: #1F4739; margin-top: 20px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f3f4f6; font-weight: bold; }
        .badge { padding: 3px 8px; border-radius: 12px; color: #fff; font-size: 10px; }
        .bg-success { background-color: #10B981; }
        .bg-secondary { background-color: #6B7280; }
        .bg-warning { background-color: #F59E0B; color: #000; }
        .text-center { text-align: center; }
        .text-muted { color: #6B7280; }
        .kpis { display: flex; gap: 16px; margin-bottom: 16px; }
        .kpi { flex: 1; border: 1px solid #ddd; border-radius: 8px; padding: 10px; text-align: center; }
        .kpi-value { font-size: 18px; font-weight: bold; color: #1F4739; }
        .kpi-label { font-size: 10px; color: #6B7280; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>Rapport clients actifs / inactifs</h1>
    <p class="text-muted">Généré le {{ now()->format('d/m/Y H:i') }}</p>

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-value">{{ number_format($totalClients, 0, ',', ' ') }}</div>
            <div class="kpi-label">Total clients</div>
        </div>
        <div class="kpi">
            <div class="kpi-value">{{ number_format($activeClients, 0, ',', ' ') }}</div>
            <div class="kpi-label">Actifs</div>
        </div>
        <div class="kpi">
            <div class="kpi-value">{{ number_format($inactiveClients, 0, ',', ' ') }}</div>
            <div class="kpi-label">Inactifs</div>
        </div>
        <div class="kpi">
            <div class="kpi-value">{{ number_format($prospectClients, 0, ',', ' ') }}</div>
            <div class="kpi-label">Prospects</div>
        </div>
        <div class="kpi">
            <div class="kpi-value">{{ number_format($convertedClients, 0, ',', ' ') }}</div>
            <div class="kpi-label">Convertis</div>
        </div>
    </div>

    <h2>Détail des clients</h2>
    <table>
        <thead>
            <tr>
                <th>Référence</th>
                <th>Nom</th>
                <th>Téléphone</th>
                <th>Email</th>
                <th>Type recherché</th>
                <th>Campagne</th>
                <th>Statut</th>
                <th>Activité</th>
                <th>Commercial</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clients as $client)
            <tr>
                <td>{{ $client->reference }}</td>
                <td>{{ $client->full_name }}</td>
                <td>{{ $client->phone }}</td>
                <td>{{ $client->email ?? '-' }}</td>
                <td>{{ $client->propertyType?->name ?? '-' }}</td>
                <td>{{ $client->campaign?->name ?? '-' }}</td>
                <td>
                    @if($client->status === 'client')
                        <span class="badge bg-success">Client</span>
                    @else
                        <span class="badge bg-warning">Prospect</span>
                    @endif
                </td>
                <td>
                    @if($client->is_active)
                        <span class="badge bg-success">Actif</span>
                    @else
                        <span class="badge bg-secondary">Inactif</span>
                    @endif
                </td>
                <td>{{ $client->assignedTo?->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center text-muted">Aucun client trouvé.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
