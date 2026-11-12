@extends('layouts.admin-pro')

@section('page-eyebrow', 'Espace comptable')
@section('page-title', 'Suivi des transactions')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1">Bonjour {{ $user->name }}</h4>
        <p class="text-muted mb-0">Votre aperçu contient uniquement les transactions et clients associés à votre compte.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Mes transactions</div><div class="fs-3 fw-bold">{{ $transactionCount }}</div></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Mes clients associés</div><div class="fs-3 fw-bold">{{ $clientCount }}</div></div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0">Transactions récentes</h5>
            @can('transactions.view')<a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>@endcan
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Référence</th><th>Date</th><th>Statut</th><th class="text-end">Montant</th></tr></thead>
                <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->reference }}</td>
                        <td>{{ $transaction->created_at?->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($transaction->status) }}</td>
                        <td class="text-end">{{ format_money($transaction->sale_price, 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Aucune transaction associée à votre compte.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
