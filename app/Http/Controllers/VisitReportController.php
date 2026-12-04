<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitReportRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\VisitReport;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class VisitReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:visit_reports.view', only: [
                'index',
                'show',
            ]),

            new Middleware('permission:visit_reports.create', only: [
                'create',
                'store',
            ]),

            new Middleware('permission:visit_reports.edit', only: [
                'edit',
                'update',
            ]),

            new Middleware('permission:visit_reports.delete', only: [
                'destroy',
            ]),

        ];
    }

    /**
     * Liste des comptes rendus
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $search = $request->search;
        $interestLevel = $request->interest_level;
        $clientPresent = $request->client_present;
        $followUpDate = $request->follow_up_date;

        $reports = VisitReport::with([
            'appointment.client',
            'appointment.property',
            'appointment.user',
        ])
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->whereHas('appointment', fn ($aq) => $aq->where('user_id', $user->id));
            })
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

        return view('visit-reports.index', compact(
            'reports',
            'search',
            'interestLevel',
            'clientPresent',
            'followUpDate'
        ));
    }

    /**
     * Formulaire de création
     */
    public function create(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $appointments = Appointment::with([
            'client',
            'property',
        ])
            ->whereDoesntHave('report')
            ->where('status', 'Effectué')
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderByDesc('appointment_date')
            ->get();

        $selectedAppointmentId = $request->integer('appointment_id') ?: null;

        return view('visit-reports.create', compact(
            'appointments',
            'selectedAppointmentId'
        ));
    }

    /**
     * Enregistrement
     */
    public function store(VisitReportRequest $request)
    {
        $report = VisitReport::create($request->validated());

        $report->load('appointment');

        $risk = AuditLog::riskLevel('visit_report_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'visit_report_created',
            'description' => 'Création du compte rendu de visite pour le rendez-vous : '
                                .$report->appointment->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'visit_report_id' => $report->id,
                'appointment_id' => $report->appointment_id,
                'appointment_ref' => $report->appointment->reference,
                'client_present' => $report->client_present,
                'interest_level' => $report->interest_level,
                'follow_up_date' => $report->follow_up_date,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('visit-reports.index')
            ->with('success', 'Compte rendu de visite créé avec succès.');
    }

    /**
     * Détails
     */
    public function show(VisitReport $visitReport)
    {
        $this->authorize('view', $visitReport);

        $visitReport->load([
            'appointment.client',
            'appointment.property',
            'appointment.user',
        ]);

        return view('visit-reports.show', compact('visitReport'));
    }

    /**
     * Formulaire modification
     */
    public function edit(VisitReport $visitReport)
    {
        $this->authorize('update', $visitReport);

        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $visitReport->load([
            'appointment.client',
            'appointment.property',
        ]);

        $appointments = Appointment::with([
            'client',
            'property',
        ])
            ->where(function ($query) use ($visitReport) {
                $query->whereDoesntHave('report')
                    ->orWhere('id', $visitReport->appointment_id);
            })
            ->where('status', 'Effectué')
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderByDesc('appointment_date')
            ->get();

        return view('visit-reports.edit', compact(
            'visitReport',
            'appointments'
        ));
    }

    /**
     * Mise à jour
     */
    public function update(VisitReportRequest $request, VisitReport $visitReport)
    {
        $this->authorize('update', $visitReport);

        $original = $visitReport->getOriginal();

        $visitReport->update($request->validated());

        $visitReport->load('appointment');

        $risk = AuditLog::riskLevel('visit_report_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'visit_report_updated',
            'description' => 'Modification du compte rendu de visite : '
                                .$visitReport->appointment->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'visit_report_id' => $visitReport->id,

                'before' => [
                    'appointment_id' => $original['appointment_id'] ?? null,
                    'client_present' => $original['client_present'] ?? null,
                    'interest_level' => $original['interest_level'] ?? null,
                    'comments' => $original['comments'] ?? null,
                    'next_action' => $original['next_action'] ?? null,
                    'follow_up_date' => $original['follow_up_date'] ?? null,
                ],

                'after' => [
                    'appointment_id' => $visitReport->appointment_id,
                    'client_present' => $visitReport->client_present,
                    'interest_level' => $visitReport->interest_level,
                    'comments' => $visitReport->comments,
                    'next_action' => $visitReport->next_action,
                    'follow_up_date' => $visitReport->follow_up_date,
                ],

                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('visit-reports.index')
            ->with('success', 'Compte rendu de visite modifié avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(VisitReport $visitReport)
    {
        $this->authorize('delete', $visitReport);

        $visitReport->load('appointment');

        $visitReportId = $visitReport->id;
        $appointmentId = $visitReport->appointment_id;
        $appointmentRef = $visitReport->appointment->reference ?? null;

        $visitReport->delete();

        $risk = AuditLog::riskLevel('visit_report_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'visit_report_deleted',
            'description' => 'Suppression du compte rendu de visite : '.$appointmentRef,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'visit_report_id' => $visitReportId,
                'appointment_id' => $appointmentId,
                'appointment_ref' => $appointmentRef,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('visit-reports.index')
            ->with('success', 'Compte rendu de visite supprimé avec succès.');
    }
}
