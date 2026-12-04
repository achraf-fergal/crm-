<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MarketingStatisticsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:marketing.statistics.view'),
        ];
    }

    public function __invoke(Request $request): JsonResponse
    {
        $periodStart = $request->date('period_start');
        $periodEnd = $request->date('period_end');
        $campaignId = $request->campaign_id;
        $sourceId = $request->source_id;

        $campaignQuery = Campaign::query()
            ->when($periodStart, fn ($q) => $q->whereDate('start_date', '>=', $periodStart))
            ->when($periodEnd, fn ($q) => $q->whereDate('end_date', '<=', $periodEnd))
            ->when($campaignId, fn ($q) => $q->where('id', $campaignId));

        $clientQuery = Client::query()
            ->when($periodStart, fn ($q) => $q->whereDate('created_at', '>=', $periodStart))
            ->when($periodEnd, fn ($q) => $q->whereDate('created_at', '<=', $periodEnd))
            ->when($campaignId, fn ($q) => $q->where('campaign_id', $campaignId))
            ->when($sourceId, fn ($q) => $q->where('client_source_id', $sourceId));

        $activeCampaigns = (clone $campaignQuery)
            ->where('status', 'active')
            ->count();

        $totalBudget = (clone $campaignQuery)->sum('budget') ?? 0;

        $totalProspects = (clone $clientQuery)->count();

        $totalVisits = (clone $clientQuery)
            ->whereHas('appointments')
            ->count();

        $totalTransactions = (clone $clientQuery)
            ->whereHas('transactions')
            ->count();

        $totalSales = (clone $clientQuery)
            ->whereHas('transactions', fn ($q) => $q->where('status', 'vendu'))
            ->count();

        $conversionRate = $totalProspects > 0
            ? round(($totalSales / $totalProspects) * 100, 2)
            : 0;

        $costPerProspect = $totalProspects > 0
            ? round($totalBudget / $totalProspects, 2)
            : 0;

        $costPerSale = $totalSales > 0
            ? round($totalBudget / $totalSales, 2)
            : 0;

        $prospectsBySource = ClientSource::select('client_sources.id', 'client_sources.name', 'client_sources.color')
            ->selectRaw('COUNT(clients.id) as prospects_count')
            ->leftJoin('clients', 'clients.client_source_id', '=', 'client_sources.id')
            ->when($campaignId, fn ($q) => $q->where('clients.campaign_id', $campaignId))
            ->when($sourceId, fn ($q) => $q->where('clients.client_source_id', $sourceId))
            ->groupBy('client_sources.id', 'client_sources.name', 'client_sources.color')
            ->havingRaw('prospects_count > 0')
            ->orderByDesc('prospects_count')
            ->get();

        $prospectsByCampaign = Campaign::select('campaigns.id', 'campaigns.name', 'campaigns.status')
            ->selectRaw('COUNT(clients.id) as prospects_count')
            ->selectRaw('COALESCE(SUM(campaigns.budget), 0) as total_budget')
            ->leftJoin('clients', 'clients.campaign_id', '=', 'campaigns.id')
            ->when($campaignId, fn ($q) => $q->where('campaigns.id', $campaignId))
            ->when($sourceId, fn ($q) => $q->where('clients.client_source_id', $sourceId))
            ->groupBy('campaigns.id', 'campaigns.name', 'campaigns.status')
            ->orderByDesc('prospects_count')
            ->get()
            ->map(function ($campaign) {
                $campaign->cost_per_prospect = $campaign->prospects_count > 0
                    ? round($campaign->total_budget / $campaign->prospects_count, 2)
                    : 0;

                return $campaign;
            });

        return response()->json([
            'success' => true,
            'data' => [
                'active_campaigns' => $activeCampaigns,
                'total_budget' => (float) $totalBudget,
                'total_prospects' => $totalProspects,
                'total_visits' => $totalVisits,
                'total_transactions' => $totalTransactions,
                'total_sales' => $totalSales,
                'conversion_rate' => $conversionRate,
                'cost_per_prospect' => $costPerProspect,
                'cost_per_sale' => $costPerSale,
                'prospects_by_source' => $prospectsBySource,
                'prospects_by_campaign' => $prospectsByCampaign,
            ],
        ]);
    }
}
