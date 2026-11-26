<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:appointments.view', only: ['index', 'show']),
            new Middleware('permission:appointments.create', only: ['store']),
            new Middleware('permission:appointments.edit', only: ['update']),
            new Middleware('permission:appointments.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des rendez-vous.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $search = $request->search;
        $status = $request->status;
        $appointmentDate = $request->appointment_date;

        $appointments = Appointment::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with([
                'client',
                'property',
                'user',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($clientQ) use ($search) {
                            $clientQ->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($propQ) use ($search) {
                            $propQ->where('reference', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($userQ) use ($search) {
                            $userQ->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($appointmentDate, function ($query) use ($appointmentDate) {
                $query->whereDate('appointment_date', $appointmentDate);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => AppointmentResource::collection($appointments),
            'meta' => [
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
                'per_page' => $appointments->perPage(),
                'total' => $appointments->total(),
            ],
        ]);
    }

    /**
     * Créer un rendez-vous.
     */
    public function store(AppointmentRequest $request): JsonResponse
    {
        try {
            $appointment = DB::transaction(function () use ($request) {
                $user = $request->user();
                $appointment = Appointment::create($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::APPOINTMENT_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::APPOINTMENT_CREATED,
                    'description' => 'Création du rendez-vous : '.$appointment->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'appointment_id' => $appointment->id,
                        'reference' => $appointment->reference,
                        'client_id' => $appointment->client_id,
                        'property_id' => $appointment->property_id,
                        'agent_id' => $appointment->user_id,
                        'appointment_date' => $appointment->appointment_date?->format('Y-m-d'),
                        'status' => $appointment->status,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $appointment;
            });

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous créé avec succès.',
                'data' => new AppointmentResource(
                    $appointment->load(['client', 'property', 'user', 'report'])
                ),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du rendez-vous.',
            ], 500);
        }
    }

    /**
     * Afficher un rendez-vous.
     */
    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        $appointment->load([
            'client',
            'property',
            'user',
            'report',
        ]);

        return response()->json([
            'success' => true,
            'data' => new AppointmentResource($appointment),
        ]);
    }

    /**
     * Modifier un rendez-vous.
     */
    public function update(AppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('update', $appointment);

        try {
            $appointment = DB::transaction(function () use ($request, $appointment) {
                $user = $request->user();
                $original = $appointment->getOriginal();

                $appointment->update($request->validated());

                $risk = AuditLog::riskLevel(AuditLog::APPOINTMENT_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::APPOINTMENT_UPDATED,
                    'description' => 'Modification du rendez-vous : '.$appointment->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'appointment_id' => $appointment->id,
                        'before' => [
                            'reference' => $original['reference'] ?? null,
                            'client_id' => $original['client_id'] ?? null,
                            'property_id' => $original['property_id'] ?? null,
                            'user_id' => $original['user_id'] ?? null,
                            'appointment_date' => $original['appointment_date'] ?? null,
                            'status' => $original['status'] ?? null,
                        ],
                        'after' => [
                            'reference' => $appointment->reference,
                            'client_id' => $appointment->client_id,
                            'property_id' => $appointment->property_id,
                            'user_id' => $appointment->user_id,
                            'appointment_date' => $appointment->appointment_date?->format('Y-m-d'),
                            'status' => $appointment->status,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $appointment;
            });

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous modifié avec succès.',
                'data' => new AppointmentResource(
                    $appointment->load(['client', 'property', 'user', 'report'])
                ),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du rendez-vous.',
            ], 500);
        }
    }

    /**
     * Supprimer un rendez-vous.
     */
    public function destroy(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('delete', $appointment);

        try {
            DB::transaction(function () use ($request, $appointment) {
                $user = $request->user();
                $reference = $appointment->reference;
                $appointmentId = $appointment->id;
                $clientId = $appointment->client_id;
                $propertyId = $appointment->property_id;

                $appointment->delete();

                $risk = AuditLog::riskLevel(AuditLog::APPOINTMENT_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::APPOINTMENT_DELETED,
                    'description' => 'Suppression du rendez-vous : '.$reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'appointment_id' => $appointmentId,
                        'reference' => $reference,
                        'client_id' => $clientId,
                        'property_id' => $propertyId,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du rendez-vous.',
            ], 500);
        }
    }
}
