<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InquiryRequest;
use App\Http\Resources\InquiryResource;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientSource;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InquiryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:inquiries.view', only: ['index', 'show']),
            new Middleware('permission:inquiries.create', only: ['store']),
            new Middleware('permission:inquiries.edit', only: ['update']),
            new Middleware('permission:inquiries.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des demandes du portail.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $search = $request->search;
        $status = $request->status;
        $type = $request->inquiry_type;

        $inquiries = Inquiry::query()
            ->when(! $isAdmin, function ($query) use ($user) {
                $query->where('assigned_to', $user->id);
            })
            ->with(['client', 'property', 'project', 'assignedTo'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($cq) use ($search) {
                            $cq->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($type, function ($query) use ($type) {
                $query->where('inquiry_type', $type);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => InquiryResource::collection($inquiries),
            'meta' => [
                'current_page' => $inquiries->currentPage(),
                'last_page' => $inquiries->lastPage(),
                'per_page' => $inquiries->perPage(),
                'total' => $inquiries->total(),
            ],
        ]);
    }

    /**
     * Afficher une demande.
     */
    public function show(Inquiry $inquiry): JsonResponse
    {
        $this->authorize('view', $inquiry);

        $inquiry->load(['client', 'property', 'project', 'assignedTo', 'activities.user']);

        return response()->json([
            'success' => true,
            'data' => new InquiryResource($inquiry),
        ]);
    }

    /**
     * Créer une demande (prospect + demande).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'inquiry_type' => ['required', Rule::in(['contact', 'visit', 'info_property', 'info_project'])],
            'property_reference' => ['nullable', 'string'],
            'project_reference' => ['nullable', 'string'],
            'message' => ['nullable', 'string', 'max:5000'],
            'preferred_date' => ['nullable', 'date'],
            'preferred_time' => ['nullable', 'date_format:H:i'],
        ]);

        try {
            $inquiry = DB::transaction(function () use ($data) {
                $source = ClientSource::firstOrCreate(
                    ['slug' => 'api'],
                    ['name' => 'API', 'color' => '#2563EB', 'status' => true, 'sort_order' => 10]
                );

                $property = null;
                $project = null;

                if (! empty($data['project_reference'])) {
                    $projects = Project::query()
                        ->where('reference', trim($data['project_reference']))
                        ->limit(2)
                        ->get();
                    if ($projects->count() > 1) {
                        throw new \InvalidArgumentException('La reference du projet est ambigue.');
                    }
                    $project = $projects->first();
                    if (! $project) {
                        throw new \InvalidArgumentException('Le projet indique est introuvable ou non publie.');
                    }
                }

                if (! empty($data['property_reference'])) {
                    $propertyQuery = Property::published()
                        ->available()
                        ->where('reference', trim($data['property_reference']));
                    if ($project) {
                        $propertyQuery->whereHas('phase', fn ($query) => $query->where('project_id', $project->id));
                    }
                    $properties = $propertyQuery->with('phase.project')->limit(2)->get();
                    if ($properties->count() > 1) {
                        throw new \InvalidArgumentException('La reference du bien est ambigue ; precisez le projet.');
                    }
                    $property = $properties->first();
                    if (! $property) {
                        throw new \InvalidArgumentException('Le bien est introuvable, non publie ou indisponible.');
                    }

                    $propertyProject = $property->phase?->project;
                    if ($project && (int) $project->id !== (int) $propertyProject?->id) {
                        throw new \InvalidArgumentException("Le bien selectionne n'appartient pas au projet specifie.");
                    }
                    $project = $propertyProject;
                }

                $email = $data['email'] ?? null;
                $client = null;

                if ($email) {
                    $client = Client::where('email', $email)->first();
                }

                if (! $client) {
                    $client = Client::create([
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                        'phone' => $data['phone'],
                        'email' => $email,
                        'status' => 'prospect',
                        'client_source_id' => $source->id,
                        'source' => 'api',
                        'assigned_to' => null,
                        'created_by' => auth()->id(),
                    ]);
                }

                if (! $client->reference) {
                    $client->update(['reference' => 'CLI-'.str_pad($client->id, 6, '0', STR_PAD_LEFT)]);
                }

                $inquiry = Inquiry::create([
                    'client_id' => $client->id,
                    'assigned_to' => null,
                    'inquiry_type' => $data['inquiry_type'],
                    'project_id' => $project?->id,
                    'property_id' => $property?->id,
                    'subject' => $this->subjectFromType($data['inquiry_type'], $property, $project),
                    'message' => $data['message'] ?? null,
                    'preferred_date' => $data['preferred_date'] ?? null,
                    'preferred_time' => $data['preferred_time'] ?? null,
                    'status' => 'new',
                ]);

                return $inquiry;
            });

            return response()->json([
                'success' => true,
                'message' => 'Demande créée avec succès.',
                'data' => new InquiryResource($inquiry->load(['client', 'property', 'project'])),
            ], 201);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la demande.',
            ], 500);
        }
    }

    /**
     * Mettre à jour une demande (traitement interne).
     */
    public function update(InquiryRequest $request, Inquiry $inquiry): JsonResponse
    {
        $this->authorize('update', $inquiry);

        try {
            $inquiry = DB::transaction(function () use ($request, $inquiry) {
                $user = $request->user();
                $validated = $request->validated();
                $originalStatus = $inquiry->status;

                if (! empty($validated['status']) && $validated['status'] !== $originalStatus) {
                    if ($validated['status'] === 'processed' && ! $inquiry->isProcessed()) {
                        $validated['processed_at'] = now();
                    }

                    if ($originalStatus === 'processed' && $validated['status'] !== 'processed') {
                        $validated['processed_at'] = null;
                    }
                }

                $inquiry->update($validated);

                $inquiry->recordActivity('status_changed', 'Statut passé de « '.($originalStatus ?? 'null').' » à « '.$inquiry->status.' »', $user->id);

                $risk = AuditLog::riskLevel(AuditLog::INQUIRY_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::INQUIRY_UPDATED,
                    'description' => 'Modification de la demande : '.$inquiry->reference,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'inquiry_id' => $inquiry->id,
                        'reference' => $inquiry->reference,
                        'status' => $inquiry->status,
                        'assigned_to' => $inquiry->assigned_to,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $inquiry;
            });

            return response()->json([
                'success' => true,
                'message' => 'Demande mise à jour avec succès.',
                'data' => new InquiryResource($inquiry->load(['client', 'property', 'project', 'assignedTo', 'activities.user'])),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la mise à jour de la demande.',
            ], 500);
        }
    }

    /**
     * Supprimer une demande.
     */
    public function destroy(Request $request, Inquiry $inquiry): JsonResponse
    {
        $this->authorize('delete', $inquiry);

        try {
            DB::transaction(function () use ($request, $inquiry) {
                $user = $request->user();
                $reference = $inquiry->reference;
                $inquiryId = $inquiry->id;

                $inquiry->delete();

                $risk = AuditLog::riskLevel(AuditLog::INQUIRY_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::INQUIRY_DELETED,
                    'description' => 'Suppression de la demande : '.$reference,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'inquiry_id' => $inquiryId,
                        'reference' => $reference,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Demande supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la demande.',
            ], 500);
        }
    }

    /**
     * Génère le sujet de la demande selon son type.
     */
    protected function subjectFromType(string $type, ?Property $property, ?Project $project): string
    {
        return match ($type) {
            'visit' => 'Demande de visite'.($property ? ' — '.$property->title : ''),
            'info_property' => 'Demande d\'informations sur un bien'.($property ? ' — '.$property->title : ''),
            'info_project' => 'Demande d\'informations sur un projet'.($project ? ' — '.$project->label : ''),
            default => 'Demande de contact',
        };
    }
}
