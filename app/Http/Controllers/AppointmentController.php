<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AppointmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:appointments.view', only: [
                'index',
                'show',
                'calendar',
                'events',
            ]),

            new Middleware('permission:appointments.create', only: [
                'create',
                'store',
            ]),

            new Middleware('permission:appointments.edit', only: [
                'edit',
                'update',
                'updateDate',
            ]),

            new Middleware('permission:appointments.delete', only: [
                'destroy',
            ]),

        ];
    }

    /**
     * Liste des rendez-vous
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $appointmentDate = $request->appointment_date;
        $commercialId = $request->commercial_id;
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        $user = auth()->user();

        $commercials = $user->hasAnyRole(['Super Administrateur', 'Administrateur'])
            ? User::role('Commercial')->orderBy('name')->get(['id', 'name'])
            : collect();

        $appointments = Appointment::with([
            'client',
            'property',
            'user',
        ])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($sub) use ($search) {
                            $sub->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($sub) use ($search) {
                            $sub->where('reference', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($sub) use ($search) {
                            $sub->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($commercialId, function ($query) use ($commercialId) {
                $query->where('user_id', $commercialId);
            })
            ->when($appointmentDate, function ($query) use ($appointmentDate) {
                $query->whereDate('appointment_date', $appointmentDate);
            })
            ->when($dateFrom, function ($query) use ($dateFrom) {
                $query->whereDate('appointment_date', '>=', $dateFrom);
            })
            ->when($dateTo, function ($query) use ($dateTo) {
                $query->whereDate('appointment_date', '<=', $dateTo);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('appointments.index', compact(
            'appointments',
            'search',
            'status',
            'appointmentDate',
            'commercialId',
            'commercials',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Formulaire création
     */
    public function create()
    {
        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $clients = Client::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $properties = Property::forUser($user)
            ->where(function ($query) {
                $query->whereDoesntHave('propertyStatus', function ($q) {
                    $q->where('code', 'sold');
                })->orWhereNull('property_status_id');
            })
            ->orderBy('reference')
            ->get();

        $users = $isAdmin
            ? User::orderBy('name')->get()
            : User::where('id', $user->id)->get();

        return view('appointments.create', compact(
            'clients',
            'properties',
            'users'
        ));
    }

    /**
     * Enregistrement
     */
    public function store(AppointmentRequest $request)
    {
        $appointment = Appointment::create($request->validated());

        $risk = AuditLog::riskLevel('appointment_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'appointment_created',
            'description' => 'Création du rendez-vous : '.$appointment->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'appointment_id' => $appointment->id,
                'reference' => $appointment->reference,
                'client_id' => $appointment->client_id,
                'property_id' => $appointment->property_id,
                'agent_id' => $appointment->user_id,
                'appointment_date' => $appointment->appointment_date,
                'status' => $appointment->status,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Rendez-vous créé avec succès.');
    }

    /**
     * Détails
     */
    public function show(Appointment $appointment)
    {
        $this->authorize('view', $appointment);

        $appointment->load([
            'client',
            'property',
            'user',
            'report',
        ]);

        return view('appointments.show', compact('appointment'));
    }

    /**
     * Formulaire modification
     */
    public function edit(Appointment $appointment)
    {
        $this->authorize('update', $appointment);

        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $clients = Client::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->orWhere('id', $appointment->client_id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        $properties = Property::forUser($user)
            ->where(function ($query) use ($soldStatusId, $appointment) {
                $query->where(function ($sq) use ($soldStatusId) {
                    $sq->where('property_status_id', '!=', $soldStatusId)
                        ->orWhereNull('property_status_id');
                })->orWhere('id', $appointment->property_id);
            })
            ->orderBy('reference')
            ->get();

        $users = $isAdmin
            ? User::orderBy('name')->get()
            : User::where('id', $appointment->user_id)->get();

        return view('appointments.edit', compact(
            'appointment',
            'clients',
            'properties',
            'users'
        ));
    }

    /**
     * Mise à jour
     */
    public function update(AppointmentRequest $request, Appointment $appointment)
    {
        $this->authorize('update', $appointment);

        $original = $appointment->getOriginal();

        $appointment->update($request->validated());

        $risk = AuditLog::riskLevel('appointment_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'appointment_updated',
            'description' => 'Modification du rendez-vous : '.$appointment->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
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
                    'appointment_date' => $appointment->appointment_date,
                    'status' => $appointment->status,
                ],

                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Rendez-vous modifié avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(Appointment $appointment)
    {
        $this->authorize('delete', $appointment);

        $reference = $appointment->reference;
        $appointmentId = $appointment->id;
        $clientId = $appointment->client_id;
        $propertyId = $appointment->property_id;

        $appointment->delete();

        $risk = AuditLog::riskLevel('appointment_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'appointment_deleted',
            'description' => 'Suppression du rendez-vous : '.$reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'appointment_id' => $appointmentId,
                'reference' => $reference,
                'client_id' => $clientId,
                'property_id' => $propertyId,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Rendez-vous supprimé avec succès.');
    }

    /**
     * Calendrier des rendez-vous
     */
    public function calendar()
    {
        return view('appointments.calendar');
    }

    /**
     * Retourne les rendez-vous au format JSON pour FullCalendar
     */
    public function events(Request $request): JsonResponse
    {
        $start = Carbon::parse($request->input('start', now()->startOfMonth()));
        $end = Carbon::parse($request->input('end', now()->endOfMonth()));

        $appointments = Appointment::with([
            'client',
            'property',
            'user',
        ])
            ->visibleInCalendar($start, $end)
            ->get();

        $events = [];

        foreach ($appointments as $appointment) {

            switch ($appointment->status) {
                case 'Planifié':
                    $color = '#C9A227';
                    break;
                case 'Confirmé':
                    $color = '#0D6EFD';
                    break;
                case 'Effectué':
                    $color = '#198754';
                    break;
                case 'Reporté':
                    $color = '#FD7E14';
                    break;
                case 'Annulé':
                    $color = '#DC3545';
                    break;
                default:
                    $color = '#6C757D';
            }

            $date = Carbon::parse($appointment->appointment_date)->format('Y-m-d');

            $events[] = [
                'id' => $appointment->id,

                'title' => $appointment->client->full_name
                            .' - '.$appointment->property->reference,

                'start' => Carbon::parse(
                    $date.' '.$appointment->start_time
                )->toIso8601String(),

                'end' => $appointment->end_time
                    ? Carbon::parse(
                        $date.' '.$appointment->end_time
                    )->toIso8601String()
                    : null,

                'color' => $color,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'textColor' => '#ffffff',

                'url' => route('appointments.show', $appointment),
            ];
        }

        return response()->json($events);
    }

    /**
     * Déplacement d'un rendez-vous dans le calendrier
     */
    public function updateDate(Request $request): JsonResponse
    {
        $request->validate([

            'id' => ['required', 'exists:appointments,id'],

            'start' => ['required'],

            'end' => ['nullable'],

        ]);

        $appointment = Appointment::findOrFail($request->id);

        $this->authorize('update', $appointment);

        $start = Carbon::parse($request->start);

        $appointment->appointment_date = $start->toDateString();

        $appointment->start_time = $start->format('H:i:s');

        if ($request->filled('end')) {

            $appointment->end_time = Carbon::parse($request->end)
                ->format('H:i:s');
        }

        $appointment->save();

        return response()->json([
            'success' => true,
        ]);
    }
}
