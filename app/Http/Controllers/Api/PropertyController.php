<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\AuditLog;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\VisitReport;
use App\Services\MaquettePropertyLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class PropertyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:properties.view', only: ['index', 'show']),
            new Middleware('permission:properties.create', only: ['store']),
            new Middleware('permission:properties.edit', only: ['update']),
            new Middleware('permission:properties.delete', only: ['destroy']),
            new Middleware('permission:property-images.delete', only: ['destroyImage']),
        ];
    }

    /**
     * Liste des biens immobiliers
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $propertyTypeId = $request->property_type_id;
        $propertyStatusId = $request->property_status_id;

        $properties = Property::with([
            'phase.project',
            'propertyType',
            'propertyStatus',
            'coverImage',
        ])
            ->forUser($request->user())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('reference', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($propertyTypeId, function ($query) use ($propertyTypeId) {
                $query->where('property_type_id', $propertyTypeId);
            })
            ->when($propertyStatusId != '', function ($query) use ($propertyStatusId) {
                $query->where('property_status_id', $propertyStatusId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => PropertyResource::collection($properties),
            'meta' => [
                'current_page' => $properties->currentPage(),
                'last_page' => $properties->lastPage(),
                'per_page' => $properties->perPage(),
                'total' => $properties->total(),
            ],
        ]);
    }

    /**
     * Créer un bien immobilier
     */
    public function store(PropertyRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $phase = \App\Models\Phase::with('project')->findOrFail($data['phase_id']);
            $this->authorize('create', [Property::class, $phase]);

            $property = DB::transaction(function () use ($request, $data) {
                $user = $request->user();
                $data['dynamic_fields'] = $this->filterDynamicFields($request);

                $property = Property::create($data);
                $this->handleImagesUpload($request, $property);

                $risk = AuditLog::riskLevel('property_created');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_created',
                    'description' => 'Création du bien : '.$property->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'property_id' => $property->id,
                        'reference' => $property->reference,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $property;
            });

            // Si le statut a été modifié, synchroniser vers la Maquette Interactive
            return response()->json([
                'success' => true,
                'message' => 'Bien immobilier ajouté avec succès.',
                'data' => new PropertyResource(
                    $property->load(['phase.project', 'propertyType', 'propertyStatus', 'images', 'coverImage'])
                ),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du bien.',
            ], 500);
        }
    }

    /**
     * Afficher un bien immobilier
     */
    public function show(Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        $property->load([
            'phase.project',
            'propertyType',
            'propertyStatus',
            'images',
        ]);

        $visitReports = VisitReport::with('appointment.client', 'appointment.user')
            ->whereHas('appointment', fn ($q) => $q->where('property_id', $property->id))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => array_merge(
                (new PropertyResource($property))->toArray(request()),
                ['visit_reports' => $visitReports]
            ),
        ]);
    }

    /** Return the latest CRM status for a Maquette CodeBien. */
    public function showByCodeBien(
        Request $request,
        string $codeBien,
        MaquettePropertyLookupService $lookup
    ): JsonResponse {
        $user = $request->user();

        abort_unless($user, 401);

        $property = $lookup->findForUser(
            $codeBien,
            $user,
            $request->query('project_reference', $request->query('project')),
            $request->query('connection')
        );

        return response()->json([
            'success' => true,
            'data' => $lookup->toMaquetteData($property),
        ]);
    }

    /**
     * Modifier un bien immobilier
     */
    public function update(PropertyRequest $request, Property $property): JsonResponse
    {
        $this->authorize('update', $property);

        try {
            $statusSync = null;
            $property = DB::transaction(function () use ($request, $property, &$statusSync) {
                $user = $request->user();
                $original = $property->getOriginal();
                $oldStatusId = $property->property_status_id;
                $oldStatus = $property->propertyStatus;

                $data = $request->validated();
                $data['dynamic_fields'] = $this->filterDynamicFields($request);

                $property->update($data);

                if ((int) $oldStatusId !== (int) $property->property_status_id) {
                    $property->load('propertyStatus');
                    $statusSync = app(\App\Services\PropertyStatusSyncManager::class)->record(
                        $property,
                        $oldStatus,
                        $property->propertyStatus,
                        $user->id,
                        $request->ip()
                    );
                }

                if ($request->filled('delete_images')) {
                    $images = PropertyImage::whereIn('id', $request->delete_images)
                        ->where('property_id', $property->id)
                        ->get();

                    foreach ($images as $image) {
                        Storage::disk('public')->delete($image->path);
                        $image->delete();
                    }
                }

                $this->handleImagesUpload($request, $property);

                if ($request->filled('cover_image_id')) {
                    $property->images()->update(['is_cover' => false]);

                    PropertyImage::where('id', $request->cover_image_id)
                        ->where('property_id', $property->id)
                        ->update(['is_cover' => true]);
                }

                $risk = AuditLog::riskLevel('property_updated');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_updated',
                    'description' => 'Modification du bien : '.$property->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'property_id' => $property->id,
                        'before' => [
                            'reference' => $original['reference'] ?? null,
                            'status' => $original['property_status_id'] ?? null,
                        ],
                        'after' => [
                            'reference' => $property->reference,
                            'status' => $property->property_status_id,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $property;
            });

            // Si le statut a été modifié, synchroniser vers la Maquette Interactive
            if ($statusSync) {
                app(\App\Services\PropertyStatusSyncManager::class)->dispatch($statusSync);
            }

            return response()->json([
                'success' => true,
                'message' => 'Bien immobilier modifié avec succès.',
                'data' => new PropertyResource(
                    $property->load(['phase.project', 'propertyType', 'propertyStatus', 'images', 'coverImage'])
                ),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du bien.',
            ], 500);
        }
    }

    /**
     * Supprimer un bien immobilier
     */
    public function destroy(Request $request, Property $property): JsonResponse
    {
        $this->authorize('delete', $property);

        try {
            DB::transaction(function () use ($request, $property) {
                $user = $request->user();
                $reference = $property->reference;
                $propertyId = $property->id;

                foreach ($property->images as $image) {
                    Storage::disk('public')->delete($image->path);
                }

                $property->delete();

                $risk = AuditLog::riskLevel('property_deleted');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'property_deleted',
                    'description' => 'Suppression du bien : '.$reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'property_id' => $propertyId,
                        'reference' => $reference,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Bien immobilier supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du bien.',
            ], 500);
        }
    }

    /**
     * Supprimer une image de bien
     */
    public function destroyImage(Request $request, PropertyImage $image): JsonResponse
    {
        $image->loadMissing('property');
        abort_unless($image->property, 404);
        $this->authorize('update', $image->property);

        try {
            Storage::disk('public')->delete($image->path);
            $image->delete();

            return response()->json([
                'success' => true,
                'message' => 'Image supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de l\'image.',
            ], 500);
        }
    }

    /**
     * Filtre les champs dynamiques vides.
     */
    protected function filterDynamicFields(Request $request): array
    {
        $dynamicFields = [];

        if (! $request->filled('dynamic_fields')) {
            return $dynamicFields;
        }

        foreach ($request->dynamic_fields as $key => $value) {
            if ($value !== null && $value !== '') {
                $dynamicFields[$key] = $value;
            }
        }

        return $dynamicFields;
    }

    /**
     * Gère l'upload des images.
     */
    protected function handleImagesUpload(Request $request, Property $property): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasCover = $property->images()->where('is_cover', true)->exists();
        $sortStart = $property->images()->max('sort_order') + 1;

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store("properties/{$property->id}", 'public');

            PropertyImage::create([
                'property_id' => $property->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'is_cover' => ! $hasCover && $index === 0,
                'sort_order' => $sortStart + $index,
            ]);
        }
    }
}
