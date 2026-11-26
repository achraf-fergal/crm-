<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientField;
use App\Models\ClientSource;
use App\Models\PropertyType;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VisitReport;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:clients.view', only: ['index', 'show']),
            new Middleware('permission:clients.create', only: ['create', 'store']),
            new Middleware('permission:clients.edit', only: ['edit', 'update']),
            new Middleware('permission:clients.delete', only: ['destroy']),

        ];
    }

    /**
     * Liste des clients/prospects
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $isActive = $request->is_active;
        $propertyType = $request->property_type_id;
        $campaignId = $request->campaign_id;
        $city = $request->city;
        $sort = $request->sort;

        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $clients = Client::with(['propertyType', 'campaign'])
            ->withCount([
                'transactions as reservations_count' => function ($query) use ($user, $isAdmin) {
                    $query->whereIn('status', [
                        Transaction::STATUS_RESERVATION,
                        Transaction::STATUS_CONTRAT_SIGNE,
                        Transaction::STATUS_PAIEMENT,
                    ])
                    ->when(! $isAdmin, function ($q) use ($user) {
                        $q->where(function ($sub) use ($user) {
                            $sub->where('user_id', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                    });
                },
                'transactions as purchases_count' => function ($query) use ($user, $isAdmin) {
                    $query->where('status', Transaction::STATUS_VENDU)
                    ->when(! $isAdmin, function ($q) use ($user) {
                        $q->where(function ($sub) use ($user) {
                            $sub->where('user_id', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                    });
                },
                'transactions as opportunities_count' => function ($query) use ($user, $isAdmin) {
                    $query->whereIn('status', [
                        Transaction::STATUS_PROSPECT,
                        Transaction::STATUS_NEGOCIATION,
                    ])
                    ->when(! $isAdmin, function ($q) use ($user) {
                        $q->where(function ($sub) use ($user) {
                            $sub->where('user_id', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                    });
                },
            ])
            ->when(! $isAdmin, function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })

            // Recherche
            ->when($search, function ($query) use ($search) {

                $query->where(function ($q) use ($search) {

                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");

                });

            })

            // Statut commercial
            ->when($status, function ($query) use ($status) {

                $query->where('status', $status);

            })

            // Activité (actif / inactif)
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

        $propertyTypes = PropertyType::where('status', true)
            ->orderBy('name')
            ->get();

        $campaigns = Campaign::orderBy('name')->get();

        return view('clients.index', compact(
            'clients',
            'search',
            'status',
            'isActive',
            'city',
            'propertyType',
            'campaignId',
            'sort',
            'propertyTypes',
            'campaigns'
        ));
    }

    /**
     * Formulaire création
     */
    public function create()
    {
        $propertyTypes = PropertyType::where('status', true)
            ->orderBy('name')
            ->get();

        $clientSources = ClientSource::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clientFields = ClientField::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $campaigns = Campaign::orderBy('name')->get();

        return view(
            'clients.create',
            compact(
                'propertyTypes',
                'clientSources',
                'clientFields',
                'campaigns'
            )
        );
    }

    /**
     * Enregistrement
     */
    public function store(ClientRequest $request)
    {
        $data = $request->validated();

        $data['created_by'] = auth()->id();

        $client = Client::create($data);

        $client->update([
            'reference' => 'CLI-'.str_pad($client->id, 6, '0', STR_PAD_LEFT),
        ]);
        if ($request->filled('custom_fields')) {

            foreach ($request->custom_fields as $fieldId => $value) {

                if ($value !== null && $value !== '') {

                    $client->fieldValues()->create([
                        'client_field_id' => $fieldId,
                        'value' => $value,
                    ]);

                }

            }

        }

        $risk = AuditLog::riskLevel('client_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_created',
            'description' => 'Création du client/prospect : '.$client->full_name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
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

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client/prospect créé avec succès.');
    }

    /**
     * Détails du client / prospect
     */
    public function show(Client $client)
    {
        $this->authorize('view', $client);

        $client->load([
            'propertyType',
            'clientSource',
            'campaign',
            'creator',
            'assignedTo',
            'fieldValues.clientField',
            'internalNotes.user',
        ]);

        $user = auth()->user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        // Transactions pour ce client (scopées selon permissions)
        $allTransactions = $client->transactions()
            ->with([
                'property.phase.project',
                'property.propertyType',
                'property.propertyStatus',
                'user',
                'paymentMethod',
            ])
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->latest()
            ->get();

        // Catégorisation des transactions
        $opportunities = $allTransactions->whereIn('status', [
            Transaction::STATUS_PROSPECT,
            Transaction::STATUS_NEGOCIATION,
        ])->values();

        $reservations = $allTransactions->whereIn('status', [
            Transaction::STATUS_RESERVATION,
            Transaction::STATUS_CONTRAT_SIGNE,
            Transaction::STATUS_PAIEMENT,
        ])->values();

        $purchases = $allTransactions->where('status', Transaction::STATUS_VENDU)->values();

        // Rendez-vous du client (scopés selon permissions)
        $appointments = $client->appointments()
            ->with([
                'property.phase.project',
                'property.propertyType',
                'user',
                'report',
            ])
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->get();

        $upcomingAppointments = $appointments->filter(function ($apt) {
            return in_array($apt->status, ['planifie', 'confirme'], true)
                && (! $apt->appointment_date || $apt->appointment_date >= now()->startOfDay());
        })->values();

        // Comptes rendus de visites (scopés selon permissions)
        $visitReports = VisitReport::with([
                'appointment.property.phase.project',
                'appointment.property.propertyType',
                'appointment.user',
            ])
            ->whereHas('appointment', function ($q) use ($client, $isAdmin, $user) {
                $q->where('client_id', $client->id)
                    ->when(! $isAdmin, function ($sub) use ($user) {
                        $sub->where('user_id', $user->id);
                    });
            })
            ->latest()
            ->get();

        // Synthèse métriques
        $metrics = [
            'total_purchases_amount' => $purchases->sum('sale_price'),
            'total_reservations_amount' => $reservations->sum('reservation_amount'),
            'purchases_count' => $purchases->count(),
            'reservations_count' => $reservations->count(),
            'opportunities_count' => $opportunities->count(),
            'visits_count' => $visitReports->count(),
            'upcoming_appointments_count' => $upcomingAppointments->count(),
        ];

        return view('clients.show', compact(
            'client',
            'visitReports',
            'allTransactions',
            'opportunities',
            'reservations',
            'purchases',
            'appointments',
            'upcomingAppointments',
            'metrics'
        ));
    }

    /**
     * Formulaire modification
     */
    public function edit(Client $client)
    {
        $this->authorize('update', $client);

        $propertyTypes = PropertyType::where('status', true)
            ->orderBy('name')
            ->get();

        $clientSources = ClientSource::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clientFields = ClientField::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $campaigns = Campaign::orderBy('name')->get();

        $client->load('fieldValues');

        return view(
            'clients.edit',
            compact(
                'client',
                'propertyTypes',
                'clientSources',
                'clientFields',
                'campaigns'
            )
        );
    }

    /**
     * Mise à jour
     */
    public function update(ClientRequest $request, Client $client)
    {
        $this->authorize('update', $client);

        $original = $client->getOriginal();

        $client->update($request->validated());
        $client->fieldValues()->delete();

        if ($request->filled('custom_fields')) {

            foreach ($request->custom_fields as $fieldId => $value) {

                if ($value !== null && $value !== '') {

                    $client->fieldValues()->create([
                        'client_field_id' => $fieldId,
                        'value' => $value,
                    ]);

                }

            }

        }

        $risk = AuditLog::riskLevel('client_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_updated',
            'description' => 'Modification du client/prospect : '.$client->full_name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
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

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client/prospect modifié avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(Client $client)
    {
        $this->authorize('delete', $client);

        $clientId = $client->id;
        $reference = $client->reference;
        $name = $client->full_name;
        $status = $client->status;

        $client->delete();

        $risk = AuditLog::riskLevel('client_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_deleted',
            'description' => 'Suppression du client/prospect : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'client_id' => $clientId,
                'reference' => $reference,
                'name' => $name,
                'status' => $status,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client/prospect supprimé avec succès.');
    }

    /**
     * Exporte la liste des clients au format CSV ou Excel.
     */
    public function export(Request $request, ExportService $exportService, string $format)
    {
        $this->authorize('viewAny', Client::class);

        $query = Client::with(['propertyType', 'clientSource', 'campaign', 'assignedTo'])
            ->when(! auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) {
                $userId = auth()->id();
                $query->where(function ($q) use ($userId) {
                    $q->where('assigned_to', $userId)
                        ->orWhere('created_by', $userId);
                });
            });

        $clients = $query->orderBy('last_name')->orderBy('first_name')->get();

        $headers = [
            'Référence',
            'Nom',
            'Prénom',
            'Téléphone',
            'Email',
            'Ville',
            'Budget',
            'Type de bien',
            'Source',
            'Campagne',
            'Statut commercial',
            'Activité',
            'Commercial',
        ];

        $data = $clients->map(fn (Client $client) => [
            'reference' => $client->reference,
            'last_name' => $client->last_name,
            'first_name' => $client->first_name,
            'phone' => $client->phone,
            'email' => $client->email ?? '',
            'city' => $client->city ?? '',
            'budget' => number_format($client->budget, 2, ',', ' '),
            'property_type' => $client->propertyType?->name ?? '',
            'source' => $client->clientSource?->name ?? '',
            'campaign' => $client->campaign?->name ?? '',
            'status' => $client->status === 'client' ? 'Client' : 'Prospect',
            'is_active' => $client->is_active ? 'Actif' : 'Inactif',
            'commercial' => $client->assignedTo?->name ?? '',
        ])->toArray();

        $filename = 'clients_'.now()->format('Y-m-d_His').'.'.$format;

        return $format === 'csv'
            ? $exportService->toCsv($data, $headers, $filename)
            : $exportService->toExcel($data, $headers, $filename);
    }

    /**
     * Importe des clients/prospects depuis un fichier CSV ou Excel.
     */
    public function import(Request $request, ImportService $importService)
    {
        $this->authorize('create', Client::class);

        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:5120',
        ]);

        $rows = $importService->toArray($request->file('file'));

        $imported = 0;
        $errors = [];

        $propertyTypes = PropertyType::all()->keyBy(fn ($type) => strtolower($type->name));
        $sources = ClientSource::all()->keyBy(fn ($source) => strtolower($source->name));
        $campaigns = Campaign::all()->keyBy(fn ($campaign) => strtolower($campaign->name));
        $commercials = User::all()->keyBy(fn ($user) => strtolower($user->email));

        foreach ($rows as $index => $row) {
            $line = $index + 2;

            $validator = Validator::make($row, [
                'Nom' => 'required|string|max:100',
                'Prénom' => 'required|string|max:100',
                'Téléphone' => 'required|string|max:20',
                'Email' => 'nullable|email|max:255',
                'Ville' => 'nullable|string|max:100',
                'Budget' => 'required|numeric|min:0',
                'Statut commercial' => 'required|in:Prospect,Client,prospect,client',
                'Activité' => 'nullable|in:Actif,Inactif,1,0,true,false',
            ]);

            if ($validator->fails()) {
                $errors[] = "Ligne {$line} : ".implode(', ', $validator->errors()->all());

                continue;
            }

            $propertyType = $row['Type de bien'] ?? null
                ? ($propertyTypes[strtolower($row['Type de bien'])] ?? null)
                : null;

            $source = $row['Source'] ?? null
                ? ($sources[strtolower($row['Source'])] ?? null)
                : null;

            $campaign = $row['Campagne'] ?? null
                ? ($campaigns[strtolower($row['Campagne'])] ?? null)
                : null;

            $commercial = $row['Commercial'] ?? null
                ? ($commercials[strtolower($row['Commercial'])] ?? null)
                : null;

            $status = strtolower($row['Statut commercial']) === 'client' ? 'client' : 'prospect';
            $isActive = ! in_array(strtolower($row['Activité'] ?? 'actif'), ['inactif', '0', 'false'], true);

            $client = Client::create([
                'first_name' => $row['Prénom'],
                'last_name' => $row['Nom'],
                'phone' => $row['Téléphone'],
                'email' => $row['Email'] ?? null,
                'city' => $row['Ville'] ?? null,
                'budget' => $row['Budget'],
                'status' => $status,
                'is_active' => $isActive,
                'property_type_id' => $propertyType?->id,
                'client_source_id' => $source?->id,
                'campaign_id' => $campaign?->id,
                'assigned_to' => $commercial?->id,
                'created_by' => auth()->id(),
            ]);

            $client->update([
                'reference' => 'CLI-'.str_pad($client->id, 6, '0', STR_PAD_LEFT),
            ]);

            $imported++;
        }

        $message = "{$imported} client(s) importé(s).";

        if (! empty($errors)) {
            return redirect()->route('clients.index')
                ->with('success', $message)
                ->with('import_errors', $errors);
        }

        return redirect()->route('clients.index')->with('success', $message);
    }

    /**
     * Télécharge le modèle d'import clients.
     */
    public function importTemplate()
    {
        $this->authorize('create', Client::class);

        $headers = [
            'Référence',
            'Nom',
            'Prénom',
            'Téléphone',
            'Email',
            'Ville',
            'Budget',
            'Type de bien',
            'Source',
            'Campagne',
            'Statut commercial',
            'Activité',
            'Commercial',
        ];

        $example = [
            'CLI-000001',
            'Lamsiah',
            'Sara',
            '06 12 34 56 78',
            'sara.lamsiah@example.com',
            'Casablanca',
            '850000',
            'Appartement',
            'Facebook',
            'Résidence Atlas Été 2026',
            'Prospect',
            'Actif',
            'commercial@example.com',
        ];

        $exportService = app(ExportService::class);

        return $exportService->toCsv([$example], $headers, 'modele_import_clients.csv');
    }
}
