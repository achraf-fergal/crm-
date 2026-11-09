<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:payment-methods.view', only: ['index', 'show']),
            new Middleware('permission:payment-methods.create', only: ['create', 'store']),
            new Middleware('permission:payment-methods.edit', only: ['edit', 'update']),
            new Middleware('permission:payment-methods.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $paymentMethods = PaymentMethod::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
        })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('payment-methods.index', compact('paymentMethods', 'search'));
    }

    public function create()
    {
        return view('payment-methods.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $method = PaymentMethod::create($data);

        $risk = AuditLog::riskLevel('payment_method_created');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'payment_method_created',
            'description' => 'Création du mode de paiement : '.$method->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'payment_method_id' => $method->id,
                'name' => $method->name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('payment-methods.index')
            ->with('success', 'Mode de paiement ajouté avec succès.');
    }

    public function show(PaymentMethod $paymentMethod)
    {
        return view('payment-methods.show', compact('paymentMethod'));
    }

    public function edit(PaymentMethod $paymentMethod)
    {
        return view('payment-methods.edit', compact('paymentMethod'));
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $original = $paymentMethod->getOriginal();

        $data = $request->validate($this->rules($paymentMethod));

        $paymentMethod->update($data);

        $risk = AuditLog::riskLevel('payment_method_updated');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'payment_method_updated',
            'description' => 'Modification du mode de paiement : '.$paymentMethod->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'payment_method_id' => $paymentMethod->id,
                'before' => [
                    'name' => $original['name'] ?? null,
                    'color' => $original['color'] ?? null,
                    'status' => $original['status'] ?? null,
                ],
                'after' => [
                    'name' => $paymentMethod->name,
                    'color' => $paymentMethod->color,
                    'status' => $paymentMethod->status,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('payment-methods.index')
            ->with('success', 'Mode de paiement modifié avec succès.');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $name = $paymentMethod->name;
        $methodId = $paymentMethod->id;

        if ($paymentMethod->transactions()->exists()) {
            return redirect()
                ->route('payment-methods.index')
                ->with('error', 'Impossible de supprimer ce mode de paiement car il est utilisé par des transactions.');
        }

        $paymentMethod->delete();

        $risk = AuditLog::riskLevel('payment_method_deleted');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'payment_method_deleted',
            'description' => 'Suppression du mode de paiement : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'payment_method_id' => $methodId,
                'name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('payment-methods.index')
            ->with('success', 'Mode de paiement supprimé avec succès.');
    }

    protected function rules(?PaymentMethod $paymentMethod = null): array
    {
        $id = $paymentMethod?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('payment_methods')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
