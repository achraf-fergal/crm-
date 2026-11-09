<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignRequest;
use App\Http\Resources\CampaignResource;
use App\Models\AuditLog;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class CampaignController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:campaigns.view', only: ['index', 'show']),
            new Middleware('permission:campaigns.create', only: ['store']),
            new Middleware('permission:campaigns.edit', only: ['update']),
            new Middleware('permission:campaigns.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des campagnes marketing.
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $status = $request->status;
        $type = $request->type;
        $channel = $request->channel;

        $campaigns = Campaign::with('creator')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($type, function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->when($channel, function ($query) use ($channel) {
                $query->where('channel', $channel);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => CampaignResource::collection($campaigns),
            'meta' => [
                'current_page' => $campaigns->currentPage(),
                'last_page' => $campaigns->lastPage(),
                'per_page' => $campaigns->perPage(),
                'total' => $campaigns->total(),
            ],
        ]);
    }

    /**
     * Afficher une campagne.
     */
    public function show(Campaign $campaign): JsonResponse
    {
        $campaign->load(['creator', 'clients' => fn ($q) => $q->limit(5)]);

        return response()->json([
            'success' => true,
            'data' => new CampaignResource($campaign),
        ]);
    }

    /**
     * Créer une campagne marketing.
     */
    public function store(CampaignRequest $request): JsonResponse
    {
        try {
            $campaign = DB::transaction(function () use ($request) {
                $user = $request->user();

                $campaign = Campaign::create([
                    ...$request->validated(),
                    'created_by' => $user->id,
                ]);

                $risk = AuditLog::riskLevel(AuditLog::CAMPAIGN_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CAMPAIGN_CREATED,
                    'description' => 'Création de la campagne marketing : '.$campaign->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'campaign_id' => $campaign->id,
                        'reference' => $campaign->reference,
                        'name' => $campaign->name,
                        'type' => $campaign->type,
                        'channel' => $campaign->channel,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $campaign;
            });

            return response()->json([
                'success' => true,
                'message' => 'Campagne marketing créée avec succès.',
                'data' => new CampaignResource($campaign->load('creator')),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la campagne.',
            ], 500);
        }
    }

    /**
     * Modifier une campagne marketing.
     */
    public function update(CampaignRequest $request, Campaign $campaign): JsonResponse
    {
        try {
            $campaign = DB::transaction(function () use ($request, $campaign) {
                $user = $request->user();
                $original = $campaign->getOriginal();

                $campaign->update($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::CAMPAIGN_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CAMPAIGN_UPDATED,
                    'description' => 'Modification de la campagne marketing : '.$campaign->name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'campaign_id' => $campaign->id,
                        'reference' => $campaign->reference,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'type' => $original['type'] ?? null,
                            'channel' => $original['channel'] ?? null,
                            'status' => $original['status'] ?? null,
                            'budget' => $original['budget'] ?? null,
                        ],
                        'after' => [
                            'name' => $campaign->name,
                            'type' => $campaign->type,
                            'channel' => $campaign->channel,
                            'status' => $campaign->status,
                            'budget' => $campaign->budget,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $campaign;
            });

            return response()->json([
                'success' => true,
                'message' => 'Campagne marketing modifiée avec succès.',
                'data' => new CampaignResource($campaign->load('creator')),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la campagne.',
            ], 500);
        }
    }

    /**
     * Supprimer une campagne marketing.
     */
    public function destroy(Request $request, Campaign $campaign): JsonResponse
    {
        try {
            if ($campaign->clients()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer cette campagne car elle est associée à des clients.',
                ], 422);
            }

            DB::transaction(function () use ($request, $campaign) {
                $user = $request->user();
                $name = $campaign->name;
                $campaignId = $campaign->id;
                $reference = $campaign->reference;

                $campaign->delete();

                $risk = AuditLog::riskLevel(AuditLog::CAMPAIGN_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CAMPAIGN_DELETED,
                    'description' => 'Suppression de la campagne marketing : '.$name,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'campaign_id' => $campaignId,
                        'reference' => $reference,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Campagne marketing supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la campagne.',
            ], 500);
        }
    }
}
