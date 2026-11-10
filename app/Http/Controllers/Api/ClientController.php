<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:clients.view', only: ['index', 'show', 'statistics']),
            new Middleware('permission:clients.create', only: ['store']),
            new Middleware('permission:clients.edit', only: ['update']),
            new Middleware('permission:clients.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des clients
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $status = $request->status;
        $isActive = $request->is_active;
        $propertyType = $request->property_type_id;
        $campaignId = $request->campaign_id;
        $city = $request->city;
        $sort = $request->sort;

$clients = $this->clientsVisibleTo($request->user())
    ->with([
        'propertyType',
        'campaign',
        'fieldValues.clientField',
    ])

            // Recherche
            ->when($search, function ($query) use ($search) {

                $query->where(function ($q) use ($search) {

                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");

                });

            })

            // Statut
            ->when($status, function ($query) use ($status) {

                $query->where('status', $status);

            })

            // Activité
            ->when($isActive !== null && $isActive !== '', function ($query) use ($isActive) {

                $query->where('is_active', (bool) $isActive);

            })

            // Ville
            ->when($city, function ($query) use ($city) {

                $query->where('city', 'like', "%{$city}%");

            })

            // Type de bien
            ->when($propertyType, function ($query) use ($propertyType) {

                $query->where('property_type_id', $propertyType);

            })

            // Campagne marketing
            ->when($campaignId, function ($query) use ($campaignId) {

                $query->where('campaign_id', $campaignId);

            });

        // Tri
        switch ($sort) {

            case 'budget_asc':
                $clients->orderBy('budget');
                break;

            case 'budget_desc':
                $clients->orderByDesc('budget');
                break;

            case 'name':
                $clients->orderBy('last_name')
                    ->orderBy('first_name');
                break;

            case 'status':
                $clients->orderBy('status');
                break;

            default:
                $clients->latest();
        }

        $clients = $clients
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => ClientResource::collection($clients),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    /**
     * Statistiques des clients/prospects
     */
public function statistics(Request $request): JsonResponse
{
    try {
        $visibleClients = $this->clientsVisibleTo($request->user());

        $total = (clone $visibleClients)->count();

        $prospects = (clone $visibleClients)
            ->where('status', 'prospect')
            ->count();

        $clients = (clone $visibleClients)
            ->where('status', 'client')
            ->count();

        $cities = (clone $visibleClients)
            ->whereNotNull('city')
            ->distinct()
            ->count('city');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'prospects' => $prospects,
                'clients' => $clients,
                'cities' => $cities,
            ],
        ]);

    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Une erreur est survenue lors du calcul des statistiques.',
        ], 500);
    }
}

    /**
     * Créer un client
     */
    public function store(ClientRequest $request): JsonResponse
    {
        try {

            $client = DB::transaction(function () use ($request) {

                $user = $request->user();

                $data = $request->validated();
                $data['created_by'] = $user->id;

                $client = Client::create($data);

                $client->update([
                    'reference' => 'CLI-'.str_pad($client->id, 6, '0', STR_PAD_LEFT),
                ]);

                $this->syncCustomFields($client, $request);

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_CREATED,
                    'description' => 'Création du client/prospect : '.$client->full_name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'client_id' => $client->id,
                        'reference' => $client->reference,
                        'first_name' => $client->first_name,
                        'last_name' => $client->last_name,
                        'phone' => $client->phone,
                        'email' => $client->email,
                        'budget' => $client->budget,
                        'property_type_id' => $client->property_type_id,
                        'campaign_id' => $client->campaign_id,
                        'status' => $client->status,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $client;

            });

            return response()->json([
                'success' => true,
                'message' => 'Client créé avec succès.',
                'data' => new ClientResource(
                    $client->load('propertyType', 'campaign', 'fieldValues.clientField')
                ),
            ], 201);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du client.',
            ], 500);

        }
    }

    /**
     * Afficher un client
     */
    public function show(Client $client): JsonResponse
    {$this->authorize('view', $client);
        $client->load([
            'propertyType',
            'campaign',
            'creator:id,name,email',
            'assignedTo:id,name,email',
            'fieldValues.clientField',
        ]);

        return response()->json([
            'success' => true,
            'data' => new ClientResource($client),
        ]);
    }

    /**
     * Modifier un client
     */
    public function update(ClientRequest $request, Client $client): JsonResponse
    {$this->authorize('update', $client);
        try {

            $client = DB::transaction(function () use ($request, $client) {

                $user = $request->user();
                $original = $client->getOriginal();
$client->update($request->validated());

// لا نحذف الحقول المخصصة إلا إذا أرسل الطلب custom_fields صراحةً.
if ($request->exists('custom_fields')) {
    $client->fieldValues()->delete();
    $this->syncCustomFields($client, $request);
}

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_UPDATED,
                    'description' => 'Modification du client/prospect : '.$client->full_name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'client_id' => $client->id,

                        'before' => [
                            'first_name' => $original['first_name'] ?? null,
                            'last_name' => $original['last_name'] ?? null,
                            'phone' => $original['phone'] ?? null,
                            'email' => $original['email'] ?? null,
                            'budget' => $original['budget'] ?? null,
                            'property_type_id' => $original['property_type_id'] ?? null,
                            'campaign_id' => $original['campaign_id'] ?? null,
                            'status' => $original['status'] ?? null,
                        ],

                        'after' => [
                            'first_name' => $client->first_name,
                            'last_name' => $client->last_name,
                            'phone' => $client->phone,
                            'email' => $client->email,
                            'budget' => $client->budget,
                            'property_type_id' => $client->property_type_id,
                            'campaign_id' => $client->campaign_id,
                            'status' => $client->status,
                        ],

                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $client;

            });

            return response()->json([
                'success' => true,
                'message' => 'Client modifié avec succès.',
                'data' => new ClientResource(
                    $client->load('propertyType', 'campaign', 'fieldValues.clientField')
                ),
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du client.',
            ], 500);

        }
    }

    /**
     * Supprimer un client
     */
    public function destroy(Request $request, Client $client): JsonResponse
    {$this->authorize('delete', $client);
        try {

            DB::transaction(function () use ($request, $client) {

                $user = $request->user();

                $clientId = $client->id;
                $reference = $client->reference;
                $name = $client->full_name;
                $status = $client->status;

                $client->delete();

                $risk = AuditLog::riskLevel(AuditLog::CLIENT_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::CLIENT_DELETED,
                    'description' => 'Suppression du client/prospect : '.$name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'client_id' => $clientId,
                        'reference' => $reference,
                        'name' => $name,
                        'status' => $status,
                        'risk_label' => $risk['label'],
                    ],
                ]);

            });

            return response()->json([
                'success' => true,
                'message' => 'Client/prospect supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du client.',
            ], 500);

        }
    }

    /**
     * Synchronise les champs personnalisés (custom_fields) d'un client.
     */protected function clientsVisibleTo(User $user): Builder
{
    $query = Client::query();

    if ($user->hasAnyRole([
        'Super Administrateur',
        'Administrateur',
    ])) {
        return $query;
    }

    return $query->where(function (Builder $q) use ($user) {
        $q->where('assigned_to', $user->getKey())
            ->orWhere('created_by', $user->getKey());
    });
}
    protected function syncCustomFields(Client $client, Request $request): void
    {
        if (! $request->filled('custom_fields')) {
            return;
        }

        foreach ($request->custom_fields as $fieldId => $value) {

            if ($value === null || $value === '') {
                continue;
            }

            $field = ClientField::find($fieldId);

            if (! $field) {
                continue;
            }

            $client->fieldValues()->create([
                'client_field_id' => $field->id,
                'value' => $value,
            ]);

        }
    }
}
