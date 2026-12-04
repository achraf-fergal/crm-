@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Mode de paiement')
@section('content')

<style>
    .payment-method-show{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .payment-method-show .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .payment-method-show .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .payment-method-show .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .payment-method-show .card-body{ padding:28px; }
    .payment-method-show .method-dot{
        width:16px; height:16px; border-radius:50%; display:inline-block; margin-right:10px;
    }
    .payment-method-show .badge{
        font-weight:600; font-size:.74rem; padding:6px 10px; border-radius:999px;
    }
    .payment-method-show .badge.bg-success{ background:#2E4F3F !important; color:#fff !important; }
    .payment-method-show .badge.bg-danger{ background:#8C3F2C !important; color:#fff !important; }
</style>

<div class="container-fluid payment-method-show">

    <div class="mb-3">
        <a href="{{ route('payment-methods.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <h4 class="mb-3">
                <span class="method-dot" style="background-color:{{ $paymentMethod->color }}"></span>
                {{ $paymentMethod->name }}
            </h4>

            <div class="row mb-4">
                <div class="col-md-6">
                    <p><strong>Slug :</strong> {{ $paymentMethod->slug }}</p>
                    <p><strong>Ordre :</strong> {{ $paymentMethod->sort_order }}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Statut :</strong>
                        @if($paymentMethod->status)
                            <span class="badge bg-success">Actif</span>
                        @else
                            <span class="badge bg-danger">Inactif</span>
                        @endif
                    </p>
                    <p><strong>Transactions associées :</strong> {{ $paymentMethod->transactions()->count() }}</p>
                </div>
            </div>

            @if($paymentMethod->description)
                <div class="mb-4">
                    <h6 class="fw-bold">Description</h6>
                    <p style="color:var(--text-muted);">{{ $paymentMethod->description }}</p>
                </div>
            @endif

            <div class="d-flex gap-2">
                @can('payment-methods.edit')
                    <a href="{{ route('payment-methods.edit', $paymentMethod) }}" class="btn btn-warning">
                        <i class="bi bi-pencil-square"></i> Modifier
                    </a>
                @endcan
                @can('payment-methods.delete')
                    <form action="{{ route('payment-methods.destroy', $paymentMethod) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" onclick="return confirm('Supprimer ce mode de paiement ?')" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Supprimer
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

</div>

@endsection
