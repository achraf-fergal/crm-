<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyRequest;
use App\Http\Requests\UpdatePropertyStatusRequest;
use App\Models\AuditLog;
use App\Models\MaquetteStatusSync;
use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\VisitReport;
use App\Services\ExportService;
use App\Services\PropertyAttributeReviewContextStore;
use App\Services\PropertyAttributeValueService;
use App\Services\PropertyImportPreviewService;
use App\Services\PropertyImportService;
use App\Services\PropertyReferenceUniqueness;
use App\Services\PropertyStatusSyncManager;
use App\Support\AttributeColumnKey;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $projects = Project::forUser($user)->orderBy('label')->get(['id', 'label']);
        $phases = Phase::with('project')
            ->whereHas('project', fn ($q) => $q->forUser($user))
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

    public function create(Request $request)
    {
        $user = $this->authenticatedUser($request);
        $projectQuery = Project::forUser($user);
        $selectedPhaseId = $request->query('phase_id');
        if ($selectedPhaseId) {
            abort_unless(Phase::whereIn('project_id', $projectQuery->select('id'))->whereKey($selectedPhaseId)->exists(), 404);
        }

        $phases = Phase::with('project')
            ->whereIn('project_id', $projectQuery->select('id'))
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyTypes = PropertyType::where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->orderBy('name')->get();
        $propertyAttributes = PropertyAttribute::approved()->with('options')->with('propertyTypes:id')->orderBy('column_name')->get()
            ->reject(fn (PropertyAttribute $attribute) => PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases))
            ->values();
        $apiConnections = ProjectApiConnection::with('project')
            ->whereIn('project_id', $projectQuery->select('id'))
            ->where('publication_status', '!=', 'archived')
            ->orderBy('name')
            ->get();

        return view(
            'properties.create',
            compact(
                'phases',
                'propertyTypes',
                'propertyStatuses',
                'apiConnections',
                'selectedPhaseId',
                'propertyAttributes'
            )
        );
    }

    public function store(PropertyRequest $request, PropertyAttributeValueService $attributeValues)
    {
        $user = $this->authenticatedUser($request);
        $data = $request->validated();
        $dynamicAttributeValues = $data['attributes'] ?? [];
        unset($data['attributes']);
        $phase = Phase::with('project')->findOrFail($data['phase_id']);
        $this->authorize('create', [Property::class, $phase]);

        $dynamicFields = [];

        if ($request->filled('dynamic_fields')) {

            foreach ($request->dynamic_fields as $key => $value) {

                if (is_string($key) && (PropertyCoreAttributeMap::field($key) !== null || $attributeValues->resolve($key) !== null)) {
                    continue;
                }

                if ($value !== null && $value !== '') {

                    $dynamicFields[$key] = $value;

                }

            }

        }

        $data['dynamic_fields'] = $dynamicFields;
        if (empty($data['maquette_api_connection_id'])) {
            $activeConn = ProjectApiConnection::query()
                ->where('project_id', $phase->project_id)
                ->published()
                ->first();
            if ($activeConn) {
                $data['maquette_api_connection_id'] = $activeConn->id;
            } elseif (filled($data['maquette_reference'] ?? null)) {
                $connectionIds = ProjectApiConnection::query()
                    ->where('project_id', $phase->project_id)
                    ->whereNull('archived_at')
                    ->where('publication_status', '!=', 'archived')
                    ->limit(2)
                    ->pluck('id');
                if ($connectionIds->count() === 1) {
                    $data['maquette_api_connection_id'] = $connectionIds->first();
                }
            }
        }

        $property = DB::transaction(function () use ($data, $dynamicAttributeValues, $attributeValues): Property {
            $created = Property::create($data);
            $attributeValues->save($created, $dynamicAttributeValues);

            return $created;
        });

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

    public function edit(Request $request, Property $property)
    {
        $this->authorize('update', $property);
        $user = $this->authenticatedUser($request);
        $projectQuery = Project::forUser($user);

        $phases = Phase::with('project')
            ->whereIn('project_id', $projectQuery->select('id'))
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyTypes = PropertyType::where('status', 1)
            ->orderBy('name')
            ->get();

        $propertyStatuses = PropertyStatus::active()->orderBy('sort_order')->orderBy('name')->get();
        $apiConnections = ProjectApiConnection::with('project')
            ->whereIn('project_id', $projectQuery->select('id'))
            ->where(function ($q) use ($property) {
                $q->where('publication_status', '!=', 'archived');
                if ($property->maquette_api_connection_id) {
                    $q->orWhere('id', $property->maquette_api_connection_id);
                }
            })
            ->orderBy('name')
            ->get();

        $property->load('images');
        $propertyAttributes = PropertyAttribute::approved()->with('options')->with('propertyTypes:id')->orderBy('column_name')->get()
            ->reject(fn (PropertyAttribute $attribute) => PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases))
            ->values();
        $property->load('attributeValues.attribute');
        $currentAttributeValues = $property->attributeValues->mapWithKeys(fn ($value) => [$value->attribute_key => $value->typedValue()])->all();

        return view(
            'properties.edit',
            compact(
                'property',
                'phases',
                'propertyTypes',
                'propertyStatuses',
                'apiConnections',
                'propertyAttributes',
                'currentAttributeValues'
            )
        );
    }

    public function update(PropertyRequest $request, Property $property, PropertyAttributeValueService $attributeValues)
    {
        $this->authorize('update', $property);
        $user = $this->authenticatedUser($request);

        $original = $property->getOriginal();

        $data = $request->validated();
        $dynamicAttributeValues = $data['attributes'] ?? [];
        unset($data['attributes']);

        $definedLegacyKeys = array_map('strval', array_keys(is_array($property->propertyType?->fields) ? $property->propertyType->fields : []));
        $dynamicFields = collect($property->dynamic_fields ?? [])
            ->filter(fn ($value, $key) => is_string($key)
                && (PropertyCoreAttributeMap::field($key) !== null
                    || $attributeValues->resolve($key) !== null
                    || ! in_array($key, $definedLegacyKeys, true)))
            ->all();

        if ($request->filled('dynamic_fields')) {

            foreach ($request->dynamic_fields as $key => $value) {

                if (is_string($key) && (PropertyCoreAttributeMap::field($key) !== null || $attributeValues->resolve($key) !== null)) {
                    continue;
                }

                if ($value !== null && $value !== '') {

                    $dynamicFields[$key] = $value;

                }

            }

        }

        $data['dynamic_fields'] = $dynamicFields;

        $targetPhase = Phase::findOrFail($data['phase_id']);
        if (empty($data['maquette_api_connection_id'])) {
            $activeConn = ProjectApiConnection::query()
                ->where('project_id', $targetPhase->project_id)
                ->published()
                ->first();
            if ($activeConn) {
                $data['maquette_api_connection_id'] = $activeConn->id;
            } elseif (filled($data['maquette_reference'] ?? null)) {
                $connectionIds = ProjectApiConnection::query()
                    ->where('project_id', $targetPhase->project_id)
                    ->whereNull('archived_at')
                    ->where('publication_status', '!=', 'archived')
                    ->limit(2)
                    ->pluck('id');
                if ($connectionIds->count() === 1) {
                    $data['maquette_api_connection_id'] = $connectionIds->first();
                }
            }
        }

        $oldStatusId = $property->property_status_id;
        DB::transaction(function () use ($property, $data, $dynamicAttributeValues, $attributeValues): void {
            $property->update($data);
            $attributeValues->save($property, $dynamicAttributeValues);
        });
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
                    ->with(['propertyStatus', 'phase.project'])
                    ->lockForUpdate()
                    ->findOrFail($property->getKey());

                $newStatus = PropertyStatus::active()
                    ->findOrFail($validated['property_status_id']);

                $oldStatus = $lockedProperty->propertyStatus;

                if ((int) $lockedProperty->property_status_id === (int) $newStatus->id) {
                    return;
                }

                $updateFields = ['property_status_id' => $newStatus->id];
                if (! $lockedProperty->maquette_api_connection_id && $lockedProperty->phase?->project_id) {
                    $activeConn = ProjectApiConnection::where('project_id', $lockedProperty->phase->project_id)
                        ->published()
                        ->first();
                    if ($activeConn) {
                        $updateFields['maquette_api_connection_id'] = $activeConn->id;
                        $lockedProperty->maquette_api_connection_id = $activeConn->id;
                    }
                }

                // This focused operation updates property_status_id (and links connection if missing).
                DB::table('properties')
                    ->where('id', $lockedProperty->getKey())
                    ->update($updateFields);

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

    private function createStatusSyncRecord(Property $property, ?PropertyStatus $oldStatus, PropertyStatus $newStatus, ?int $userId, ?string $ipAddress): MaquetteStatusSync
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

        $dynamicAttributes = PropertyAttribute::approved()
            ->where('is_public', true)
            ->orderBy('column_key')
            ->get(['id', 'column_key', 'data_type']);
        $valuesByProperty = PropertyAttributeValue::query()
            ->whereIn('property_id', $properties->modelKeys())
            ->whereIn('attribute_key', $dynamicAttributes->pluck('column_key'))
            ->get()
            ->groupBy('property_id');

        $headers = ['Référence', 'Titre', 'Description', 'Projet', 'Tranche', 'Type', 'Statut', 'Surface', 'Prix'];
        foreach ($dynamicAttributes as $attribute) {
            $headers[] = 'feature.'.$attribute->column_key;
        }
        $data = $properties->map(function (Property $property) use ($dynamicAttributes, $valuesByProperty): array {
            $row = [
                $property->reference,
                $property->title,
                $property->description ?? '',
                $property->phase?->project?->label ?? '',
                $property->phase?->name ?? '',
                $property->propertyType?->name ?? '',
                $property->propertyStatus?->name ?? '',
                $property->surface,
                $property->price,
            ];
            $values = ($valuesByProperty->get($property->id) ?? collect())->keyBy('attribute_key');
            foreach ($dynamicAttributes as $attribute) {
                $value = $values->get($attribute->column_key);
                $row[] = $value === null ? '' : match ($attribute->data_type) {
                    'boolean' => $value->value_boolean === null ? '' : ($value->value_boolean ? 'true' : 'false'),
                    'integer' => $value->value_integer ?? '',
                    'decimal' => $value->value_number ?? '',
                    default => $value->value_text ?? '',
                };
            }

            return $row;
        })->all();

        $filename = 'biens_'.now()->format('Y-m-d_His').'.'.$format;

        return $format === 'csv'
            ? $exportService->toCsv($data, $headers, $filename)
            : $exportService->toExcel($data, $headers, $filename);
    }

    public function previewImport(Request $request, PropertyImportService $importService, PropertyImportPreviewService $previewService)
    {
        $this->authorize('create', Property::class);
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'extensions:csv,xlsx,xls', 'max:5120'],
            'mode' => ['sometimes', 'in:create,update'],
            'phase_id' => ['nullable', 'integer', 'exists:phases,id'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('properties.index')->withErrors($validator)->with('show_import_modal', true);
        }

        $upload = $request->file('file');
        $userId = (int) $request->user()->getKey();
        $directory = "property-import-previews/{$userId}";
        $disk = Storage::disk('local');
        foreach ($disk->files($directory) as $oldFile) {
            if ($disk->lastModified($oldFile) < now()->subDay()->timestamp) {
                $disk->delete($oldFile);
            }
        }

        $token = (string) Str::uuid();
        $extension = strtolower($upload->getClientOriginalExtension());
        $storedPath = $disk->putFileAs($directory, $upload, $token.'.'.$extension);
        if (! is_string($storedPath)) {
            return redirect()->route('properties.index')
                ->with('error', 'Le fichier ne peut pas être conservé pour confirmation.')
                ->with('show_import_modal', true);
        }

        $path = $disk->path($storedPath);
        $metadata = [
            'user_id' => $userId,
            'path' => $storedPath,
            'sha256' => hash_file('sha256', $path),
            'original_name' => $upload->getClientOriginalName(),
            'mime' => $upload->getClientMimeType(),
            'mode' => $request->input('mode', 'create'),
            'phase_id' => $request->filled('phase_id') ? (int) $request->input('phase_id') : null,
            'created_at' => now()->timestamp,
        ];
        $parsed = $importService->read($upload);
        $preview = $previewService->build($parsed, $metadata['mode'], $metadata['phase_id'], $request->user());
        $canConfirm = ($parsed['errors'] ?? []) === [];
        if (! $canConfirm) {
            $disk->delete($storedPath);

            return redirect()->route('properties.index')
                ->with('import_summary', ['imported' => 0, 'failed' => count($parsed['errors'])])
                ->with('import_errors', $parsed['errors'])
                ->with('error', 'Aucun bien n’a été importé. Corrigez les en-têtes ou les colonnes du fichier.')
                ->with('show_import_modal', true);
        }
        $request->session()->put("property_import_previews.{$token}", $metadata);

        return response()->view('properties.import-preview', compact('preview', 'token', 'canConfirm'));
    }

    public function confirmImport(Request $request, PropertyImportService $importService, PropertyImportPreviewService $previewService, PropertyAttributeValueService $attributeValues, PropertyReferenceUniqueness $referenceUniqueness)
    {
        $this->authorize('create', Property::class);
        $token = (string) $request->input('preview_token', '');
        abort_unless(Str::isUuid($token), 404);
        $sessionKey = "property_import_previews.{$token}";
        $metadata = $request->session()->get($sessionKey);
        abort_unless(is_array($metadata)
            && (int) ($metadata['user_id'] ?? 0) === (int) $request->user()->getKey()
            && is_string($metadata['path'] ?? null)
            && (int) ($metadata['created_at'] ?? 0) >= now()->subMinutes(30)->timestamp, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($metadata['path']), 404);
        $path = $disk->path($metadata['path']);
        abort_unless(is_file($path) && hash_file('sha256', $path) === ($metadata['sha256'] ?? null), 409);

        $upload = new UploadedFile(
            $path,
            (string) ($metadata['original_name'] ?? basename($path)),
            (string) ($metadata['mime'] ?? 'application/octet-stream'),
            UPLOAD_ERR_OK,
            true,
        );
        $request->files->set('file', $upload);
        $request->merge([
            'mode' => $metadata['mode'],
            'phase_id' => $metadata['phase_id'],
        ]);
        $request->attributes->set('property_import_confirmed', true);

        try {
            return $this->import($request, $importService, $previewService, $attributeValues, $referenceUniqueness);
        } finally {
            $disk->delete($metadata['path']);
            $request->session()->forget($sessionKey);
        }
    }

    public function import(Request $request, PropertyImportService $importService, PropertyImportPreviewService $previewService, PropertyAttributeValueService $attributeValues, PropertyReferenceUniqueness $referenceUniqueness)
    {
        abort_unless($request->attributes->get('property_import_confirmed') === true, 403);

        $this->authorize('create', Property::class);

        $uploadValidator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'extensions:csv,xlsx,xls', 'max:5120'],
            'mode' => ['sometimes', 'in:create,update'],
        ], [
            'file.required' => 'Veuillez sélectionner un fichier CSV ou Excel.',
            'file.extensions' => 'Formats acceptés : CSV, XLSX et XLS.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        if ($uploadValidator->fails()) {
            return redirect()->route('properties.index')
                ->withErrors($uploadValidator)
                ->with('show_import_modal', true);
        }

        $parsed = $importService->read($request->file('file'));
        $imported = 0;
        $errors = $parsed['errors'];
        $seenProjectReferences = [];
        $mode = $request->input('mode', 'create');
        $pendingAttributeSummary = [];
        $isMaquetteSheet = ($parsed['schema'] ?? 'standard') === 'maquette';
        $maquettePhase = null;
        if ($isMaquetteSheet) {
            $user = $this->authenticatedUser($request);
            $maquettePhase = Phase::with('project')
                ->whereKey($request->input('phase_id'))
                ->whereHas('project', fn ($query) => $query->forUser($user))
                ->first();

            if (! $maquettePhase) {
                return redirect()->route('properties.index')
                    ->with('import_errors', ['Pour ce format Excel, sélectionnez une tranche accessible avant l’import.'])
                    ->with('show_import_modal', true);
            }
        }

        if (($parsed['blocked_headers'] ?? []) !== [] && ! $isMaquetteSheet) {
            $blockedErrors = [];
            foreach ($parsed['blocked_headers'] as $heading => $attribute) {
                if (! $attribute instanceof PropertyAttribute) {
                    continue;
                }
                match ($attribute->status) {
                    'pending_review' => $blockedErrors[] = "L’attribut « {$heading} » fait l’objet d’une révision en attente. Approuvez sa définition avant de réimporter.",
                    'approved' => $blockedErrors[] = "L’attribut « {$heading} » est approuvé mais inactif. Activez sa définition avant de réimporter.",
                    'disabled' => $blockedErrors[] = "L’attribut « {$heading} » est désactivé. Restaurez sa définition avant de réimporter.",
                    'rejected' => $blockedErrors[] = "L’attribut « {$heading} » a été rejeté. Rouvrez sa définition avant de réimporter.",
                    default => $blockedErrors[] = "L’attribut « {$heading} » n’est pas disponible à l’importation.",
                };
            }

            return redirect()->route('properties.index')
                ->with('import_errors', $blockedErrors)
                ->with('show_import_modal', true);
        }

        if (($parsed['unknown_headers'] ?? []) !== [] && ! $isMaquetteSheet) {
            $authorizationFailures = collect($previewService->build(
                $parsed,
                $mode,
                $request->filled('phase_id') ? (int) $request->input('phase_id') : null,
                $this->authenticatedUser($request),
            )['rows'])->flatMap(fn (array $row) => $row['errors'])->filter(fn (string $error) => in_array($error, [
                'Projet introuvable ou inaccessible.',
                'Tranche introuvable dans le projet.',
                'Vous ne pouvez pas modifier ce bien.',
            ], true))->unique()->values();

            if ($authorizationFailures->isNotEmpty()) {
                return redirect()->route('properties.index')
                    ->with('import_errors', $authorizationFailures->all())
                    ->with('show_import_modal', true);
            }
        }

        foreach ($parsed['unknown_headers'] ?? [] as $unknownKey => $heading) {
            $columnKey = AttributeColumnKey::fromHeading($heading);

            $attribute = PropertyAttribute::firstOrCreate(
                ['column_key' => $columnKey],
                [
                    'column_name' => $heading,
                    'aliases' => [$heading],
                    'description' => null,
                    'data_type' => 'text',
                    'unit' => null,
                    'is_active' => false,
                    'is_public' => false,
                    'is_filterable' => false,
                    'is_semantic' => false,
                    'is_chatbot_visible' => false,
                    'status' => 'pending_review',
                ],
            );

            if ($attribute->status !== 'pending_review') {
                return redirect()
                    ->route('properties.index')
                    ->with('import_errors', [
                        "L’attribut « {$heading} » existe déjà avec un état incompatible. Une révision administrative est nécessaire.",
                    ])
                    ->with('show_import_modal', true);
            }
            $sampleValues = collect($parsed['records'])->pluck($unknownKey)->filter(fn ($value) => $value !== null && $value !== '')->take(3)->values()->all();
            $rowCount = collect($parsed['records'])->filter(fn ($record) => isset($record[$unknownKey]) && $record[$unknownKey] !== '')->count();
            $pendingAttributeSummary[] = ['id' => $attribute->id, 'column_name' => $heading, 'sample_values' => $sampleValues, 'row_count' => $rowCount];
            app(PropertyAttributeReviewContextStore::class)->put($attribute, $rowCount, $sampleValues);
        }
        if ($pendingAttributeSummary !== []) {
            return redirect()->route('properties.index')
                ->with('import_summary', ['imported' => 0, 'failed' => 0])
                ->with('pending_attribute_summary', $pendingAttributeSummary)
                ->with('import_mode', $mode)
                ->with('import_phase_id', $request->input('phase_id'))
                ->with('success', 'Des colonnes inconnues ont été mises en attente. Aucune ligne de ce fichier n’a été importée. Approuvez leurs définitions puis réimportez le fichier.');
        }
        foreach ($parsed['records'] as $row) {
            $line = (int) ($row['_row_number'] ?? 0);
            if (! empty($row['_cell_errors'])) {
                array_push($errors, ...$row['_cell_errors']);

                continue;
            }
            unset($row['_row_number']);
            $dynamicValues = array_diff_key($row, array_flip([
                'reference', 'title', 'description', 'project', 'phase', 'type', 'status', 'surface', 'price',
                'building', 'apartment_number', 'floor', 'surface_habitable', 'surface_terrasse', 'surface_cadastrale',
                't360', 'id_gesimo', 'has_2d', 'has_3d',
                '_cell_errors',
            ]));
            foreach (array_keys($dynamicValues) as $key) {
                if (str_starts_with($key, '_unknown_')) {
                    unset($dynamicValues[$key]);
                }
            }

            if ($isMaquetteSheet) {
                $reference = $importService->normalizeText($row['reference'] ?? null);
                $rawType = $importService->normalizeText($row['type'] ?? null);
                $surface = $importService->normalizeNumber($row['surface_habitable'] ?? $row['surface'] ?? null);

                if ($reference === null || mb_strlen($reference) > 50 || $rawType === null || $surface === null || $surface < 0) {
                    $errors[] = "Ligne Excel {$line} : vérifiez les colonnes ID, TYPE et SUR_APP (surface numérique).";

                    continue;
                }

                $referenceKey = $referenceUniqueness->key((int) $maquettePhase->project_id, $reference);
                if (isset($seenProjectReferences[$referenceKey])) {
                    $errors[] = "Ligne Excel {$line} : la reference {$reference} apparait plusieurs fois pour ce projet dans le fichier.";

                    continue;
                }
                $seenProjectReferences[$referenceKey] = true;

                $referenceMatches = $referenceUniqueness->matchesInProject((int) $maquettePhase->project_id, $reference);
                if ($referenceMatches->count() > 1) {
                    $errors[] = "Ligne Excel {$line} : la reference {$reference} est ambigue dans ce projet et doit etre reconciliee.";

                    continue;
                }
                $existing = $referenceMatches->first();
                if ($existing && (int) $existing->phase_id !== (int) $maquettePhase->id) {
                    $errors[] = "Ligne Excel {$line} : la reference {$reference} est deja utilisee dans une autre tranche du meme projet.";

                    continue;
                }
                if ($existing && $mode === 'create') {
                    $errors[] = "Ligne Excel {$line} : la reference {$reference} existe deja dans ce projet.";

                    continue;
                }
                if (! $existing && $mode === 'update') {
                    $errors[] = "Ligne Excel {$line} : aucun bien correspondant a la reference {$reference} dans ce projet.";

                    continue;
                }
                if ($existing && $mode === 'update') {
                    $this->authorize('update', $existing);
                }
                $isCommercial = str_contains($importService->normalizeMatch($rawType), 'mag')
                    || str_contains($importService->normalizeMatch($rawType), 'commercial');
                $propertyType = PropertyType::query()
                    ->where('status', true)
                    ->where(function ($query) use ($isCommercial) {
                        $query->where('name', $isCommercial ? 'Magasin' : 'Appartement')
                            ->when($isCommercial, fn ($q) => $q->orWhere('name', 'Local commercial'));
                    })
                    ->first() ?? PropertyType::query()->where('status', true)->first();
                $propertyStatus = PropertyStatus::active()->default()->first()
                    ?? PropertyStatus::where('code', 'available')->first()
                    ?? PropertyStatus::active()->orderByDesc('is_default')->first();

                if (! $propertyType || ! $propertyStatus) {
                    $errors[] = "Ligne Excel {$line} : configurez au moins un type de bien et un statut actif avant l’import.";

                    continue;
                }

                $apartment = $importService->normalizeText($row['apartment_number'] ?? null);
                $building = $importService->normalizeText($row['building'] ?? null);
                $title = trim(($isCommercial ? 'Local commercial' : 'Appartement').' '.($apartment ?: $reference).($building ? " - {$building}" : ''));

                try {
                    DB::transaction(function () use ($row, $reference, $rawType, $surface, $maquettePhase, $propertyType, $propertyStatus, $title, $existing, $mode, $dynamicValues, $attributeValues, $parsed): Property {
                        $data = [
                            'phase_id' => $maquettePhase->id,
                            'property_type_id' => $propertyType->id,
                            'property_status_id' => $propertyStatus->id,
                            'reference' => $reference,
                            'title' => $title,
                            'description' => null,
                            'building' => $row['building'] ?? null,
                            'apartment_number' => $row['apartment_number'] ?? null,
                            'floor' => $row['floor'] ?? null,
                            'architectural_type' => $rawType,
                            'surface' => $surface,
                            'surface_habitable' => $surface,
                            'surface_terrasse' => $row['surface_terrasse'] ?? null,
                            'surface_cadastrale' => $row['surface_cadastrale'] ?? null,
                            't360' => $row['t360'] ?? null,
                            'id_gesimo' => $row['id_gesimo'] ?? null,
                            'has_2d' => $row['has_2d'] ?? null,
                            'has_3d' => $row['has_3d'] ?? null,
                            'price' => 0,
                        ];
                        if ($existing && $mode === 'update') {
                            unset($data['property_status_id'], $data['is_published'], $data['published_at'], $data['is_featured'], $data['maquette_api_connection_id'], $data['maquette_reference']);
                            foreach (['description', 'building', 'apartment_number', 'floor', 'surface_terrasse', 'surface_cadastrale', 't360', 'id_gesimo'] as $field) {
                                if (! array_key_exists($field, $row) || $row[$field] === null || $row[$field] === '') {
                                    unset($data[$field]);
                                }
                            }
                            if (! array_key_exists('has_2d', $row) || $row['has_2d'] === null) {
                                unset($data['has_2d']);
                            }
                            if (! array_key_exists('has_3d', $row) || $row['has_3d'] === null) {
                                unset($data['has_3d']);
                            }
                            unset($data['description'], $data['price']);
                            $existing->update($data);
                            $property = $existing;
                        } else {
                            $property = Property::create([...$data, 'is_published' => true]);
                        }
                        $attributeValues->save($property, $dynamicValues, $parsed['source_headers'] ?? []);

                        return $property;
                    });
                    $imported++;
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $column => $messages) {
                        $source = $parsed['source_headers'][$column] ?? $parsed['source_headers'][str_replace('attributes.', '', $column)] ?? $column;
                        $errors[] = "Ligne Excel {$line}, colonne « {$source} » : ".implode(' ', $messages);
                    }
                } catch (\Throwable $exception) {
                    Log::error('A Maquette property import row failed to save.', [
                        'excel_row' => $line,
                        'exception_class' => $exception::class,
                    ]);
                    $errors[] = "Ligne Excel {$line} : le bien n’a pas pu être enregistré. Vérifiez les données de cette ligne.";
                }

                continue;
            }

            foreach (['reference', 'title', 'description', 'project', 'phase', 'type', 'status'] as $field) {
                $row[$field] = $importService->normalizeText($row[$field] ?? null);
            }
            $row['surface'] = $importService->normalizeNumber($row['surface'] ?? null);
            $row['price'] = $importService->normalizeNumber($row['price'] ?? null);

            $validator = Validator::make($row, [
                'reference' => 'required|string|max:50',
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'project' => 'required|string',
                'phase' => 'required|string',
                'type' => 'required|string',
                'status' => 'nullable|string',
                'surface' => 'required|numeric|min:0',
                'price' => 'required|numeric|min:0',
            ], [
                'reference.required' => 'La référence est obligatoire.',
                'reference.max' => 'La référence ne doit pas dépasser 50 caractères.',
                'reference.unique' => 'Cette référence existe déjà.',
                'title.required' => 'Le titre est obligatoire.',
                'title.max' => 'Le titre ne doit pas dépasser 255 caractères.',
                'project.required' => 'Le projet est obligatoire.',
                'phase.required' => 'La tranche est obligatoire.',
                'type.required' => 'Le type de bien est obligatoire.',
                'surface.required' => 'La surface est obligatoire.',
                'surface.numeric' => 'La surface doit être un nombre valide.',
                'surface.min' => 'La surface doit être supérieure ou égale à zéro.',
                'price.required' => 'Le prix est obligatoire.',
                'price.numeric' => 'Le prix doit être un nombre valide.',
                'price.min' => 'Le prix doit être supérieur ou égal à zéro.',
            ]);

            if ($validator->fails()) {
                $errors[] = "Ligne Excel {$line} : ".implode(' ', $validator->errors()->all());

                continue;
            }

            $projectKey = $importService->normalizeMatch($row['project']);
            $projects = Project::query()->forUser($this->authenticatedUser($request))->get()->filter(fn (Project $candidate) => $importService->normalizeMatch($candidate->label) === $projectKey
                || $importService->normalizeMatch($candidate->reference) === $projectKey
            )->values();

            if ($projects->count() !== 1) {
                $reason = $projects->isEmpty() ? 'est introuvable' : 'correspond à plusieurs projets';
                $errors[] = "Ligne Excel {$line} : le projet « {$row['project']} » {$reason}.";

                continue;
            }
            $project = $projects->first();

            $phaseKey = $importService->normalizeMatch($row['phase']);
            $phases = $project->phases()->get()->filter(fn (Phase $candidate) => $importService->normalizeMatch($candidate->name) === $phaseKey
                || $importService->normalizeMatch($candidate->reference) === $phaseKey
            )->values();

            if ($phases->count() !== 1) {
                $reason = $phases->isEmpty() ? 'est introuvable dans le projet sélectionné' : 'correspond à plusieurs tranches du projet sélectionné';
                $errors[] = "Ligne Excel {$line} : la tranche « {$row['phase']} » {$reason}.";

                continue;
            }
            $phase = $phases->first();

            $reference = trim((string) $row['reference']);
            $referenceKey = $referenceUniqueness->key((int) $phase->project_id, $reference);
            if (isset($seenProjectReferences[$referenceKey])) {
                $errors[] = "Ligne Excel {$line} : la reference {$reference} apparait plusieurs fois pour ce projet dans le fichier.";

                continue;
            }
            $seenProjectReferences[$referenceKey] = true;

            $referenceMatches = $referenceUniqueness->matchesInProject((int) $phase->project_id, $reference);
            if ($referenceMatches->count() > 1) {
                $errors[] = "Ligne Excel {$line} : la reference {$reference} est ambigue dans ce projet et doit etre reconciliee.";

                continue;
            }
            $existing = $referenceMatches->first();
            if ($existing && (int) $existing->phase_id !== (int) $phase->id) {
                $errors[] = "Ligne Excel {$line} : la reference {$reference} est deja utilisee dans une autre tranche du meme projet.";

                continue;
            }
            if ($existing && $mode === 'create') {
                $errors[] = "Ligne Excel {$line} : la reference {$reference} existe deja dans ce projet.";

                continue;
            }
            if (! $existing && $mode === 'update') {
                $errors[] = "Ligne Excel {$line} : aucun bien correspondant a la reference {$reference} dans ce projet.";

                continue;
            }
            if ($existing && $mode === 'update') {
                $this->authorize('update', $existing);
            }
            $typeKey = $importService->normalizeMatch($row['type']);
            $propertyTypes = PropertyType::query()->get()->filter(fn (PropertyType $candidate) => $importService->normalizeMatch($candidate->name) === $typeKey
            )->values();
            if ($propertyTypes->count() !== 1) {
                $reason = $propertyTypes->isEmpty() ? 'est introuvable' : 'correspond à plusieurs types de bien';
                $errors[] = "Ligne Excel {$line} : le type « {$row['type']} » {$reason}.";

                continue;
            }
            $propertyType = $propertyTypes->first();

            if ($existing && $mode === 'update') {
                $propertyStatus = $existing->propertyStatus;
            } elseif ($row['status'] !== null) {
                $statusKey = $importService->normalizeMatch($row['status']);
                $statuses = PropertyStatus::query()->get()->filter(fn (PropertyStatus $candidate) => $importService->normalizeMatch($candidate->name) === $statusKey
                    || $importService->normalizeMatch($candidate->code) === $statusKey
                )->values();
                if ($statuses->count() !== 1) {
                    $reason = $statuses->isEmpty() ? 'est introuvable' : 'correspond à plusieurs statuts';
                    $errors[] = "Ligne Excel {$line} : le statut « {$row['status']} » {$reason}.";

                    continue;
                }
                $propertyStatus = $statuses->first();
            } else {
                $propertyStatus = PropertyStatus::where('code', 'available')->first();
                if (! $propertyStatus) {
                    $errors[] = "Ligne Excel {$line} : le statut par défaut « available » est absent de la configuration.";

                    continue;
                }
            }

            try {
                DB::transaction(function () use ($row, $reference, $phase, $propertyType, $propertyStatus, $existing, $mode, $dynamicValues, $attributeValues, $parsed): void {
                    $data = [
                        'reference' => $reference,
                        'title' => $row['title'],
                        'description' => $row['description'],
                        'phase_id' => $phase->id,
                        'property_type_id' => $propertyType->id,
                        'property_status_id' => $propertyStatus->id,
                        'surface' => $row['surface'],
                        'price' => $row['price'],
                    ];
                    if ($existing && $mode === 'update') {
                        unset($data['property_status_id']);
                        $existing->update($data);
                        $property = $existing;
                    } else {
                        $property = Property::create([...$data, 'is_published' => true]);
                    }
                    $attributeValues->save($property, $dynamicValues, $parsed['source_headers'] ?? []);
                });
                $imported++;
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $column => $messages) {
                    $source = $parsed['source_headers'][$column] ?? $parsed['source_headers'][str_replace('attributes.', '', $column)] ?? $column;
                    $errors[] = "Ligne Excel {$line}, colonne « {$source} » : ".implode(' ', $messages);
                }
            } catch (\Throwable $exception) {
                Log::error('A property import row failed to save.', [
                    'excel_row' => $line,
                    'exception_class' => $exception::class,
                ]);
                $errors[] = "Ligne Excel {$line} : le bien n’a pas pu être enregistré. Vérifiez les données de cette ligne.";
            }
        }

        $failed = count($errors);
        $redirect = redirect()->route('properties.index')
            ->with('import_summary', ['imported' => $imported, 'failed' => $failed]);
        if ($pendingAttributeSummary !== []) {
            $redirect->with('pending_attribute_summary', $pendingAttributeSummary);
        }

        if ($errors !== []) {
            $redirect->with('import_errors', $errors);
        }
        if ($imported === 0) {
            return $redirect->with('error', 'Aucun bien n’a été importé. Consultez les erreurs du fichier.');
        }

        return $redirect->with('success', "{$imported} bien(s) importé(s), {$failed} ligne(s) en erreur.");
    }

    public function importTemplate(Request $request, ExportService $exportService)
    {
        $this->authorize('create', Property::class);

        $format = strtolower((string) $request->query('format', 'csv'));
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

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

        return $format === 'csv'
            ? $exportService->toCsv([$example], $headers, 'modele_import_biens.csv')
            : $exportService->toExcel([$example], $headers, 'modele_import_biens.xlsx');
    }

    public function destroyImage(PropertyImage $image)
    {
        $image->loadMissing('property.phase.project');
        abort_unless($image->property, 404);
        $this->authorize('update', $image->property);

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
