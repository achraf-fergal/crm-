<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VisitReportRequest;
use App\Http\Resources\VisitReportResource;
use App\Models\AuditLog;
use App\Models\VisitReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class VisitReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:visit_reports.view', only: ['index', 'show']),
            new Middleware('permission:visit_reports.create', only: ['store']),
            new Middleware('permission:visit_reports.edit', only: ['update']),
            new Middleware('permission:visit_reports.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des comptes rendus de visite.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $search = $request->search;
        $interestLevel = $request->interest_level;
        $clientPresent = $request->client_present;
        $followUpDate = $request->follow_up_date;

        $reports = VisitReport::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->whereHas('appointment', fn ($aq) => $aq->where('user_id', $user->id));
            })
            ->with([
                'appointment.client',
                'appointment.property',
                'appointment.user',
            ])
            ->when($search, function ($query) use ($search) {
                $query->whereHas('appointment', function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($c) use ($search) {
                            $c->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($p) use ($search) {
                            $p->where('reference', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($u) use ($search) {
                            $u->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($interestLevel, function ($query) use ($interestLevel) {
                $query->where('interest_level', $interestLevel);
            })
            ->when($clientPresent !== null && $clientPresent !== '', function ($query) use ($clientPresent) {
                $query->where('client_present', $clientPresent);
            })
            ->when($followUpDate, function ($query) use ($followUpDate) {
                $query->whereDate('follow_up_date', $followUpDate);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => VisitReportResource::collection($reports),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    /**
     * Créer un compte rendu de visite.
     */
    public function store(VisitReportRequest $request): JsonResponse
    {
        try {
            $report = DB::transaction(function () use ($request) {
                $user = $request->user();
                $report = VisitReport::create($request->validated());
                $report->load('appointment');

                $risk = AuditLog::riskLevel(AuditLog::VISIT_REPORT_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::VISIT_REPORT_CREATED,
                    'description' => 'Création du compte rendu de visite pour le rendez-vous : '.$report->appointment->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'visit_report_id' => $report->id,
                        'appointment_id' => $report->appointment_id,
                        'appointment_ref' => $report->appointment->reference,
                        'client_present' => $report->client_present,
                        'interest_level' => $report->interest_level,
                        'follow_up_date' => $report->follow_up_date?->format('Y-m-d'),
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $report;
            });

            return response()->json([
                'success' => true,
                'message' => 'Compte rendu de visite créé avec succès.',
                'data' => new VisitReportResource(
                    $report->load(['appointment.client', 'appointment.property', 'appointment.user'])
                ),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du compte rendu de visite.',
            ], 500);
        }
    }

    /**
     * Afficher un compte rendu de visite.
     */
    public function show(VisitReport $visit_report): JsonResponse
    {
        $this->authorize('view', $visit_report);

        $visit_report->load([
            'appointment.client',
            'appointment.property',
            'appointment.user',
        ]);

        return response()->json([
            'success' => true,
            'data' => new VisitReportResource($visit_report),
        ]);
    }

    /**
     * Modifier un compte rendu de visite.
     */
    public function update(VisitReportRequest $request, VisitReport $visit_report): JsonResponse
    {
        $this->authorize('update', $visit_report);

        try {
            $report = DB::transaction(function () use ($request, $visit_report) {
                $user = $request->user();
                $original = $visit_report->getOriginal();

                $visit_report->update($request->validated());
                $visit_report->load('appointment');

                $risk = AuditLog::riskLevel(AuditLog::VISIT_REPORT_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::VISIT_REPORT_UPDATED,
                    'description' => 'Modification du compte rendu de visite : '.$visit_report->appointment->reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'visit_report_id' => $visit_report->id,
                        'before' => [
                            'appointment_id' => $original['appointment_id'] ?? null,
                            'client_present' => $original['client_present'] ?? null,
                            'interest_level' => $original['interest_level'] ?? null,
                            'comments' => $original['comments'] ?? null,
                            'next_action' => $original['next_action'] ?? null,
                            'follow_up_date' => $original['follow_up_date'] ?? null,
                        ],
                        'after' => [
                            'appointment_id' => $visit_report->appointment_id,
                            'client_present' => $visit_report->client_present,
                            'interest_level' => $visit_report->interest_level,
                            'comments' => $visit_report->comments,
                            'next_action' => $visit_report->next_action,
                            'follow_up_date' => $visit_report->follow_up_date?->format('Y-m-d'),
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $visit_report;
            });

            return response()->json([
                'success' => true,
                'message' => 'Compte rendu de visite modifié avec succès.',
                'data' => new VisitReportResource(
                    $report->load(['appointment.client', 'appointment.property', 'appointment.user'])
                ),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du compte rendu de visite.',
            ], 500);
        }
    }

    /**
     * Supprimer un compte rendu de visite.
     */
    public function destroy(Request $request, VisitReport $visit_report): JsonResponse
    {
        $this->authorize('delete', $visit_report);

        try {
            DB::transaction(function () use ($request, $visit_report) {
                $user = $request->user();
                $visit_report->load('appointment');

                $visit_reportId = $visit_report->id;
                $appointmentId = $visit_report->appointment_id;
                $appointmentRef = $visit_report->appointment->reference ?? null;

                $visit_report->delete();

                $risk = AuditLog::riskLevel(AuditLog::VISIT_REPORT_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::VISIT_REPORT_DELETED,
                    'description' => 'Suppression du compte rendu de visite : '.$appointmentRef,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'visit_report_id' => $visit_reportId,
                        'appointment_id' => $appointmentId,
                        'appointment_ref' => $appointmentRef,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Compte rendu de visite supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du compte rendu de visite.',
            ], 500);
        }
    }
}
