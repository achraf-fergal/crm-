<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TransactionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:transactions.view', only: ['index', 'show']),
            new Middleware('permission:transactions.create', only: ['create', 'store']),
            new Middleware('permission:transactions.edit', only: ['edit', 'update']),
            new Middleware('permission:transactions.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des transactions
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $clientId = $request->client_id;
        $propertyId = $request->property_id;
        $commercialId = $request->commercial_id;
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        $user = auth()->user();

        $commercials = $user->hasAnyRole(['Super Administrateur', 'Administrateur'])
            ? User::role('Commercial')->orderBy('name')->get(['id', 'name'])
            : collect();

        $transactions = Transaction::with([
            'client',
            'property',
            'user',
        ])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($sub) use ($search) {
                            $sub->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('property', function ($sub) use ($search) {
                            $sub->where('reference', 'like', "%{$search}%")
                                ->orWhere('title', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($commercialId, function ($query) use ($commercialId) {
                $query->where('user_id', $commercialId);
            })
            ->when($clientId, function ($query) use ($clientId) {
                $query->where('client_id', $clientId);
            })
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->when($dateFrom, function ($query) use ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            })
            ->when($dateTo, function ($query) use ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('transactions.index', compact(
            'transactions',
            'search',
            'status',
            'clientId',
            'propertyId',
            'commercialId',
            'commercials',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Formulaire création
     */
    public function create(Request $request)
    {
        $clients = Client::orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        $properties = Property::where(function ($query) use ($soldStatusId) {
            $query->where('property_status_id', '!=', $soldStatusId)
                ->orWhereNull('property_status_id');
        })
            ->orWhere('id', $request->property_id)
            ->orderBy('reference')
            ->get();

        $users = User::orderBy('name')->get();

        $appointments = Appointment::with('client', 'property')
            ->when($request->appointment_id, function ($query) use ($request) {
                $query->where('id', $request->appointment_id);
            })
            ->orderBy('appointment_date', 'desc')
            ->get();

        $appointment = $request->filled('appointment_id')
            ? Appointment::with('client', 'property')->find($request->appointment_id)
            : null;

        $transaction = new Transaction([
            'client_id' => $request->client_id ?? $appointment?->client_id,
            'property_id' => $request->property_id ?? $appointment?->property_id,
            'user_id' => $request->user_id ?? $appointment?->user_id ?? auth()->id(),
            'appointment_id' => $request->appointment_id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => $appointment?->property?->price ?? null,
        ]);

        $paymentMethods = PaymentMethod::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('transactions.create', compact(
            'clients',
            'properties',
            'users',
            'appointments',
            'paymentMethods',
            'transaction'
        ));
    }

    /**
     * Enregistrement
     */
    public function store(TransactionRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();

        try {
            $transaction = Transaction::create($data);
        } catch (\InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['property_id' => $e->getMessage()]);
        }

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_CREATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_CREATED,
            'description' => 'Création de la transaction : '.$transaction->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'client_id' => $transaction->client_id,
                'property_id' => $transaction->property_id,
                'user_id' => $transaction->user_id,
                'appointment_id' => $transaction->appointment_id,
                'status' => $transaction->status,
                'sale_price' => $transaction->sale_price,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction créée avec succès.');
    }

    /**
     * Détails
     */
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        $transaction->load([
            'client',
            'property',
            'user',
            'paymentMethod',
            'appointment',
            'creator',
        ]);

        return view('transactions.show', compact('transaction'));
    }

    /**
     * Formulaire modification
     */
    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $clients = Client::orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');

        $properties = Property::where(function ($query) use ($soldStatusId) {
            $query->where('property_status_id', '!=', $soldStatusId)
                ->orWhereNull('property_status_id');
        })
            ->orWhere('id', $transaction->property_id)
            ->orderBy('reference')
            ->get();

        $users = User::orderBy('name')->get();

        $appointments = Appointment::with('client', 'property')
            ->where('client_id', $transaction->client_id)
            ->orWhere('id', $transaction->appointment_id)
            ->orderBy('appointment_date', 'desc')
            ->get();

        $paymentMethods = PaymentMethod::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('transactions.edit', compact(
            'transaction',
            'clients',
            'properties',
            'users',
            'appointments',
            'paymentMethods'
        ));
    }

    /**
     * Mise à jour
     */
    public function update(TransactionRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $original = $transaction->getOriginal();

        try {
            $transaction->update($request->validated());
        } catch (\InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['property_id' => $e->getMessage()]);
        }

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_UPDATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_UPDATED,
            'description' => 'Modification de la transaction : '.$transaction->reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'before' => [
                    'status' => $original['status'] ?? null,
                    'sale_price' => $original['sale_price'] ?? null,
                    'client_id' => $original['client_id'] ?? null,
                    'property_id' => $original['property_id'] ?? null,
                    'user_id' => $original['user_id'] ?? null,
                    'appointment_id' => $original['appointment_id'] ?? null,
                ],
                'after' => [
                    'status' => $transaction->status,
                    'sale_price' => $transaction->sale_price,
                    'client_id' => $transaction->client_id,
                    'property_id' => $transaction->property_id,
                    'user_id' => $transaction->user_id,
                    'appointment_id' => $transaction->appointment_id,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction modifiée avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        $transactionId = $transaction->id;
        $reference = $transaction->reference;

        $transaction->delete();

        $risk = AuditLog::riskLevel(AuditLog::TRANSACTION_DELETED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::TRANSACTION_DELETED,
            'description' => 'Suppression de la transaction : '.$reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'transaction_id' => $transactionId,
                'reference' => $reference,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction supprimée avec succès.');
    }
}
