<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyRequest;
use App\Http\Requests\UpdatePropertyStatusRequest;
use App\Models\AuditLog;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\VisitReport;
use App\Services\ExportService;
use App\Services\ImportService;
use App\Services\PropertyStatusSyncManager;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PropertyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:properties.view', only: ['index', 'show']),
            new Middleware('permission:properties.create', only: ['create', 'store']),
            new Middleware('permission:properties.edit', only: ['edit', 'update']),
            new Middleware('permission:properties.edit', only: ['updateStatus']),
            new Middleware('permission:properties.delete', only: ['destroy']),
            new Middleware('permission:property-images.delete', only: ['destroyImage']),

        ];
    }

    public function index(Request $request)
    {
        $user = $this->authenticatedUser($request);
        $search = $request->search;
        $projectId = $request->project_id;
        $phaseId = $request->phase_id;
        $propertyTypeId = $request->property_type_id;
        $propertyStatusId = $request->property_status_id;
        $priceMin = $request->price_min;
        $priceMax = $request->price_max;
        $surfaceMin = $request->surface_min;
        $surfaceMax = $request->surface_max;
        $sort = $request->sort;

        $projects = Project::orderBy('label')->get(['id', 'label']);
        $phases = Phase::with('project')
            ->when($projectId, function ($query) use ($projectId) {
                $query->where('project_id', $projectId);
            })
            ->where('status', 1)
            ->orderBy('name')
            ->get();
        $propertyTypes = PropertyType::orderBy('name')->get();
        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->orderBy('name')->get();

        $properties = Property::with([
            'phase.project',
            'propertyType',
            'propertyStatus',
            'coverImage',
            'latestMaquetteStatusSync',
        ])
            ->forUser($user)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($phaseId, function ($query) use ($phaseId) {
                $query->where('phase_id', $phaseId);
            })
            ->when($projectId, function ($query) use ($projectId) {
                $query->whereHas('phase', function ($q) use ($projectId) {
                    $q->where('project_id', $projectId);
                });
            })
            ->when($propertyTypeId, function ($query) use ($propertyTypeId) {
                $query->where('property_type_id', $propertyTypeId);
            })
            ->when($propertyStatusId !== null && $propertyStatusId !== '', function ($query) use ($propertyStatusId) {
                $query->where('property_status_id', $propertyStatusId);
            })
            ->when($priceMin !== null && $priceMin !== '', function ($query) use ($priceMin) {
                $query->where('price', '>=', $priceMin);
            })
            ->when($priceMax !== null && $priceMax !== '', function ($query) use ($priceMax) {
                $query->where('price', '<=', $priceMax);
            })
            ->when($surfaceMin !== null && $surfaceMin !== '', function ($query) use ($surfaceMin) {
                $query->where('surface', '>=', $surfaceMin);
            })
            ->when($surfaceMax !== null && $surfaceMax !== '', function ($query) use ($surfaceMax) {
                $query->where('surface', '<=', $surfaceMax);
            })
            ->when($sort, function ($query) use ($sort) {
                match ($sort) {
                    'price_asc' => $query->orderBy('price', 'asc'),
                    'price_desc' => $query->orderBy('price', 'desc'),
                    'surface_asc' => $query->orderBy('surface', 'asc'),
                    'surface_desc' => $query->orderBy('surface', 'desc'),
                    'reference_asc' => $query->orderBy('reference', 'asc'),
                    'reference_desc' => $query->orderBy('reference', 'desc'),
                    default => $query->latest(),
                };
            }, function ($query) {
                $query->latest();
            })
            ->paginate(10)
            ->withQueryString();

        return view('properties.index', compact(
            'properties',
            'search',
            'projects',
            'projectId',
            'phases',
            'phaseId',
            'propertyTypes',
            'propertyTypeId',
            'propertyStatuses',
            'propertyStatusId',
            'priceMin',
            'priceMax',
            'surfaceMin',
            'surfaceMax',
            'sort'
        ));
    }

    public function create()
    {
        $phases = Phase::with('project')
            ->where('status', 1)
            ->get();

        $propertyTypes = PropertyType::where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->orderBy('name')->get();

        return view(
            'properties.create',
            compact(
                'phases',
                'propertyTypes',
                'propertyStatuses'
            )
        );
    }

    public function store(PropertyRequest $request)
    {
        $user = $this->authenticatedUser($request);
        $data = $request->validated();

        $dynamicFields = [];

        if ($request->filled('dynamic_fields')) {

            foreach ($request->dynamic_fields as $key => $value) {

                if ($value !== null && $value !== '') {

                    $dynamicFields[$key] = $value;

                }

            }

        }

        $data['dynamic_fields'] = $dynamicFields;

        $property = Property::create($data);

        $this->handleImagesUpload($request, $property);

        $risk = AuditLog::riskLevel('property_created');

        AuditLog::create([

            'user_id' => (int) $user->getAuthIdentifier(),

            'action' => 'property_created',

            'description' => 'Création du bien : '.$property->reference,

            'ip_address' => request()->ip(),

            'risk_score' => $risk['score'],

            'details' => [
                'created_by' => $user->name,
                'property_id' => $property->id,
                'reference' => $property->reference,
                'risk_label' => $risk['label'],
            ],

        ]);

        return redirect()

            ->route('properties.index')

            ->with('success', 'Bien immobilier ajouté avec succès.');

    }

    public function show(Property $property)
    {
        $this->authorize('view', $property);

        $property->load([

            'phase.project',

            'propertyType',

            'propertyStatus',

            'images',
            'latestMaquetteStatusSync',

        ]);

        $visitReports = VisitReport::with('appointment.client', 'appointment.user')
            ->whereHas('appointment', fn ($q) => $q->where('property_id', $property->id))
            ->latest()
            ->get();

        return view(
            'properties.show',
            compact('property', 'visitReports')
        );
    }

    public function edit(Property $property)
    {
        $this->authorize('update', $property);

        $phases = Phase::with('project')
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyTypes = PropertyType::where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->orderBy('name')->get();

        $property->load('images');

        return view(
            'properties.edit',
            compact(
                'property',
                'phases',
                'propertyTypes',
                'propertyStatuses'
            )
        );
    }

    public function update(PropertyRequest $request, Property $property)
    {
        $this->authorize('update', $property);
        $user = $this->authenticatedUser($request);

        $original = $property->getOriginal();

        $data = $request->validated();

        $dynamicFields = [];

        if ($request->filled('dynamic_fields')) {

            foreach ($request->dynamic_fields as $key => $value) {

                if ($value !== null && $value !== '') {

                    $dynamicFields[$key] = $value;

                }

            }

        }

        $data['dynamic_fields'] = $dynamicFields;

        $oldStatusId = $property->property_status_id;
        $property->update($data);
        $statusSync = null;
        if ((int) $oldStatusId !== (int) $property->property_status_id) {
            $property->load('propertyStatus');
            $statusSync = $this->createStatusSyncRecord($property, PropertyStatus::find($oldStatusId), $property->propertyStatus, (int) $user->getAuthIdentifier(), $request->ip());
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

            'user_id' => (int) $user->getAuthIdentifier(),

            'action' => 'property_updated',

            'description' => 'Modification du bien : '.$property->reference,

            'ip_address' => request()->ip(),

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

        // Si le statut a changé, synchroniser vers la Maquette Interactive
        if ($statusSync !== null && $statusSync->status === 'pending') {
            app(PropertyStatusSyncManager::class)->dispatch($statusSync);
        }

        return redirect()
            ->route('properties.index')
            ->with('success', 'Bien immobilier modifié avec succès.');
    }

    public function updateStatus(UpdatePropertyStatusRequest $request, Property $property)
    {
        $this->authorize('update', $property);
        $user = $this->authenticatedUser($request);

        $validated = $request->validated();

        $statusSync = null;
        try {
            DB::transaction(function () use ($request, $property, $validated, $user, &$statusSync): void {
                $lockedProperty = Property::query()
                    ->with('propertyStatus')
                    ->lockForUpdate()
                    ->findOrFail($property->getKey());

                $newStatus = PropertyStatus::active()
                    ->findOrFail($validated['property_status_id']);

                $oldStatus = $lockedProperty->propertyStatus;

                if ((int) $lockedProperty->property_status_id === (int) $newStatus->id) {
                    return;
                }

                // This focused operation intentionally updates no other property column.
                DB::table('properties')
                    ->where('id', $lockedProperty->getKey())
                    ->update(['property_status_id' => $newStatus->id]);

                $lockedProperty->property_status_id = $newStatus->id;
                $statusSync = $this->createStatusSyncRecord($lockedProperty, $oldStatus, $newStatus, (int) $user->getAuthIdentifier(), $request->ip());

                $risk = AuditLog::riskLevel(AuditLog::PROPERTY_STATUS_CHANGED);

                AuditLog::create([
                    'user_id' => (int) $user->getAuthIdentifier(),
                    'action' => AuditLog::PROPERTY_STATUS_CHANGED,
                    'description' => 'Changement du statut du bien : '.$lockedProperty->reference,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'property_id' => $lockedProperty->id,
                        'reference' => $lockedProperty->reference,
                        'old_status' => [
                            'id' => $oldStatus?->id,
                            'code' => $oldStatus?->code,
                            'name' => $oldStatus?->name,
                        ],
                        'new_status' => [
                            'id' => $newStatus->id,
                            'code' => $newStatus->code,
                            'name' => $newStatus->name,
                        ],
                        'changed_at' => now()->toIso8601String(),
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Le statut du bien n’a pas pu être modifié. Veuillez réessayer.');
        }

        // Synchronisation non-bloquante vers la Maquette Interactive
        if ($statusSync !== null && $statusSync->status === 'pending') {
            app(PropertyStatusSyncManager::class)->dispatch($statusSync);
        }

        return redirect()
            ->route('properties.index')
            ->with('success', 'Le statut du bien a été modifié avec succès.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function createStatusSyncRecord(Property $property, ?PropertyStatus $oldStatus, PropertyStatus $newStatus, ?int $userId, ?string $ipAddress): \App\Models\MaquetteStatusSync
    {
        return app(PropertyStatusSyncManager::class)->record($property, $oldStatus, $newStatus, $userId, $ipAddress);
    }

    public function destroy(Request $request, Property $property)
    {
        $this->authorize('delete', $property);
        $user = $this->authenticatedUser($request);

        $reference = $property->reference;
        $propertyId = $property->id;

        foreach ($property->images as $image) {

            Storage::disk('public')->delete($image->path);

        }

        $property->delete();

        $risk = AuditLog::riskLevel('property_deleted');

        AuditLog::create([

            'user_id' => (int) $user->getAuthIdentifier(),

            'action' => 'property_deleted',

            'description' => 'Suppression du bien : '.$reference,

            'ip_address' => request()->ip(),

            'risk_score' => $risk['score'],

            'details' => [
                'deleted_by' => $user->name,
                'property_id' => $propertyId,
                'reference' => $reference,
                'risk_label' => $risk['label'],
            ],

        ]);

        return redirect()
            ->route('properties.index')
            ->with('success', 'Bien immobilier supprimé avec succès.');
    }

    public function export(Request $request, ExportService $exportService, string $format)
    {
        $this->authorize('viewAny', Property::class);
        $user = $this->authenticatedUser($request);

        $properties = Property::with(['phase.project', 'propertyType', 'propertyStatus'])
            ->forUser($user)
            ->get();

        $headers = ['Référence', 'Titre', 'Description', 'Projet', 'Tranche', 'Type', 'Statut', 'Surface', 'Prix'];
        $data = $properties->map(fn (Property $property) => [
            'reference' => $property->reference,
            'title' => $property->title,
            'description' => $property->description ?? '',
            'project' => $property->phase?->project?->label ?? '',
            'phase' => $property->phase?->name ?? '',
            'type' => $property->propertyType?->name ?? '',
            'status' => $property->propertyStatus?->name ?? '',
            'surface' => $property->surface,
            'price' => $property->price,
        ])->toArray();

        $filename = 'biens_'.now()->format('Y-m-d_His').'.'.$format;

        return $format === 'csv'
            ? $exportService->toCsv($data, $headers, $filename)
            : $exportService->toExcel($data, $headers, $filename);
    }

    public function import(Request $request, ImportService $importService)
    {
        $this->authorize('create', Property::class);

        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:5120',
        ]);

        $rows = $importService->toArray($request->file('file'));

        $imported = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $validator = Validator::make($row, [
                'Référence' => 'required|string|max:255|unique:properties,reference',
                'Titre' => 'required|string|max:255',
                'Projet' => 'required|string',
                'Tranche' => 'required|string',
                'Type' => 'required|string',
                'Statut' => 'nullable|string',
                'Surface' => 'required|numeric|min:0',
                'Prix' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                $errors[] = "Ligne {$line} : ".implode(', ', $validator->errors()->all());

                continue;
            }

            $project = Project::where('label', $row['Projet'])
                ->orWhere('reference', $row['Projet'])
                ->first();

            if (! $project) {
                $errors[] = "Ligne {$line} : le projet '{$row['Projet']}' n'existe pas.";

                continue;
            }

            $phase = Phase::where('project_id', $project->id)
                ->where(function ($q) use ($row) {
                    $q->where('name', $row['Tranche'])
                        ->orWhere('reference', $row['Tranche']);
                })
                ->first();

            if (! $phase) {
                $errors[] = "Ligne {$line} : la tranche '{$row['Tranche']}' n'existe pas dans le projet '{$row['Projet']}'.";

                continue;
            }

            $propertyType = PropertyType::where('name', $row['Type'])->first();
            if (! $propertyType) {
                $errors[] = "Ligne {$line} : le type de bien '{$row['Type']}' n'existe pas.";

                continue;
            }

            $propertyStatus = null;
            if (! empty($row['Statut'])) {
                $propertyStatus = PropertyStatus::where('name', $row['Statut'])
                    ->orWhere('code', $row['Statut'])
                    ->first();
                if (! $propertyStatus) {
                    $errors[] = "Ligne {$line} : le statut '{$row['Statut']}' n'existe pas.";

                    continue;
                }
            } else {
                $propertyStatus = PropertyStatus::where('code', 'available')->first();
            }

            Property::create([
                'reference' => $row['Référence'],
                'title' => $row['Titre'],
                'description' => $row['Description'] ?? null,
                'phase_id' => $phase->id,
                'property_type_id' => $propertyType->id,
                'property_status_id' => $propertyStatus?->id,
                'surface' => $row['Surface'],
                'price' => $row['Prix'],
            ]);

            $imported++;
        }

        $message = "{$imported} bien(s) importé(s).";
        if (! empty($errors)) {
            return redirect()->route('properties.index')
                ->with('success', $message)
                ->with('import_errors', $errors);
        }

        return redirect()->route('properties.index')->with('success', $message);
    }

    public function importTemplate()
    {
        $this->authorize('create', Property::class);

        $headers = ['Référence', 'Titre', 'Description', 'Projet', 'Tranche', 'Type', 'Statut', 'Surface', 'Prix'];
        $example = [
            'PROP-0001',
            'Appartement T3 avec terrasse',
            'Superbe appartement lumineux',
            'Résidence Atlas',
            'Phase 1',
            'Appartement',
            'Disponible',
            120,
            1500000,
        ];

        $exportService = app(ExportService::class);

        return $exportService->toCsv([$example], $headers, 'modele_import_biens.csv');
    }

    public function destroyImage(PropertyImage $image)
    {
        Storage::disk('public')->delete($image->path);

        $image->delete();

        return response()->json(['success' => true]);
    }

    private function handleImagesUpload(Request $request, Property $property): void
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
