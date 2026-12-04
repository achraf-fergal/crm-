<?php

namespace App\Http\Controllers;

use App\Http\Requests\CampaignRequest;
use App\Models\AuditLog;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CampaignController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:campaigns.view', only: ['index', 'show']),
            new Middleware('permission:campaigns.create', only: ['create', 'store']),
            new Middleware('permission:campaigns.edit', only: ['edit', 'update']),
            new Middleware('permission:campaigns.delete', only: ['destroy']),
            new Middleware('permission:campaigns.toggle', only: ['toggleStatus']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $type = $request->type;
        $channel = $request->channel;
        $status = $request->status;

        $campaigns = Campaign::with('creator')
            ->withCount('clients')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($type, function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->when($channel, function ($query) use ($channel) {
                $query->where('channel', $channel);
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('campaigns.index', compact(
            'campaigns',
            'search',
            'type',
            'channel',
            'status'
        ));
    }

    public function create()
    {
        return view('campaigns.create');
    }

    public function store(CampaignRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();

        $campaign = Campaign::create($data);

        $this->log('campaign_created', 'Création de la campagne : '.$campaign->name, [
            'campaign_id' => $campaign->id,
            'name' => $campaign->name,
        ]);

        return redirect()
            ->route('campaigns.index')
            ->with('success', 'Campagne ajoutée avec succès.');
    }

    public function show(Campaign $campaign)
    {
        $campaign->load(['creator', 'clients']);

        return view('campaigns.show', compact('campaign'));
    }

    public function edit(Campaign $campaign)
    {
        return view('campaigns.edit', compact('campaign'));
    }

    public function update(CampaignRequest $request, Campaign $campaign)
    {
        $original = $campaign->getOriginal();

        $campaign->update($request->validated());

        $this->log('campaign_updated', 'Modification de la campagne : '.$campaign->name, [
            'campaign_id' => $campaign->id,
            'before' => [
                'name' => $original['name'] ?? null,
                'status' => $original['status'] ?? null,
            ],
            'after' => [
                'name' => $campaign->name,
                'status' => $campaign->status,
            ],
        ]);

        return redirect()
            ->route('campaigns.index')
            ->with('success', 'Campagne modifiée avec succès.');
    }

    public function destroy(Campaign $campaign)
    {
        if ($campaign->clients()->exists()) {
            return redirect()
                ->route('campaigns.index')
                ->with('error', 'Impossible de supprimer cette campagne car elle est liée à des prospects.');
        }

        $name = $campaign->name;
        $campaignId = $campaign->id;

        $campaign->delete();

        $this->log('campaign_deleted', 'Suppression de la campagne : '.$name, [
            'campaign_id' => $campaignId,
            'name' => $name,
        ]);

        return redirect()
            ->route('campaigns.index')
            ->with('success', 'Campagne supprimée avec succès.');
    }

    public function toggleStatus(Campaign $campaign)
    {
        $oldStatus = $campaign->status;

        $campaign->update([
            'status' => $campaign->status === 'active' ? 'planned' : 'active',
        ]);

        $this->log('campaign_status_toggled', 'Changement de statut de la campagne : '.$campaign->name, [
            'campaign_id' => $campaign->id,
            'before' => $oldStatus,
            'after' => $campaign->status,
        ]);

        $message = $campaign->status === 'active'
            ? 'Campagne activée avec succès.'
            : 'Campagne désactivée avec succès.';

        return redirect()
            ->route('campaigns.index')
            ->with('success', $message);
    }

    protected function log(string $action, string $description, array $details = []): void
    {
        $risk = AuditLog::riskLevel($action);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => array_merge($details, [
                'created_by' => auth()->user()->name,
                'risk_label' => $risk['label'],
            ]),
        ]);
    }
}
