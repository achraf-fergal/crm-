<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhaseRequest;
use App\Http\Resources\PhaseResource;
use App\Models\AuditLog;
use App\Models\Phase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class PhaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:phases.view', only: ['index', 'show']),
            new Middleware('permission:phases.create', only: ['store']),
            new Middleware('permission:phases.edit', only: ['update']),
            new Middleware('permission:phases.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des tranches
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $phases = Phase::with('project')
                ->forUser($request->user())
                ->when($search, function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('project', function ($q) use ($search) {
                            $q->where('label', 'like', "%{$search}%");
                        });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => PhaseResource::collection($phases),
                'meta' => [
                    'current_page' => $phases->currentPage(),
                    'last_page' => $phases->lastPage(),
                    'per_page' => $phases->perPage(),
                    'total' => $phases->total(),
                ],
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des tranches.',
            ], 500);

        }
    }

    /**
     * Créer une tranche
     */
    public function store(PhaseRequest $request): JsonResponse
    {
        try {

            $phase = DB::transaction(function () use ($request) {

                $user = $request->user();

                $phase = Phase::create($request->validated());

                $risk = AuditLog::riskLevel('phase_created');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'phase_created',
                    'description' => 'Création de la tranche : '.$phase->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'phase_id' => $phase->id,
                        'reference' => $phase->reference,
                        'name' => $phase->name,
                        'project_id' => $phase->project_id,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $phase;

            });

            return response()->json([
                'success' => true,
                'message' => 'Tranche créée avec succès.',
                'data' => new PhaseResource($phase->load('project')),
            ], 201);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la tranche.',
            ], 500);

        }
    }

    /**
     * Afficher une tranche
     */
    public function show(Phase $phase): JsonResponse
    {
        $phase->load('project');

        return response()->json([
            'success' => true,
            'data' => new PhaseResource($phase),
        ]);
    }

    /**
     * Modifier une tranche
     */
    public function update(PhaseRequest $request, Phase $phase): JsonResponse
    {
        try {

            $phase = DB::transaction(function () use ($request, $phase) {

                $user = $request->user();
                $original = $phase->getOriginal();

                $phase->update($request->validated());

                $risk = AuditLog::riskLevel('phase_updated');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'phase_updated',
                    'description' => 'Modification de la tranche : '.$phase->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'phase_id' => $phase->id,
                        'before' => [
                            'reference' => $original['reference'] ?? null,
                            'name' => $original['name'] ?? null,
                            'project_id' => $original['project_id'] ?? null,
                        ],
                        'after' => [
                            'reference' => $phase->reference,
                            'name' => $phase->name,
                            'project_id' => $phase->project_id,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $phase;

            });

            return response()->json([
                'success' => true,
                'message' => 'Tranche modifiée avec succès.',
                'data' => new PhaseResource($phase->load('project')),
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la tranche.',
            ], 500);

        }
    }

    /**
     * Supprimer une tranche
     */
    public function destroy(Request $request, Phase $phase): JsonResponse
    {
        try {

            DB::transaction(function () use ($request, $phase) {

                $user = $request->user();

                $name = $phase->name;
                $reference = $phase->reference;
                $phaseId = $phase->id;
                $projectId = $phase->project_id;

                $phase->delete();

                $risk = AuditLog::riskLevel('phase_deleted');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'phase_deleted',
                    'description' => 'Suppression de la tranche : '.$name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'phase_id' => $phaseId,
                        'reference' => $reference,
                        'name' => $name,
                        'project_id' => $projectId,
                        'risk_label' => $risk['label'],
                    ],
                ]);

            });

            return response()->json([
                'success' => true,
                'message' => 'Tranche supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la tranche.',
            ], 500);

        }
    }
}
