@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Modifier le mode de paiement')
@section('content')

<style>
    .payment-method-form-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .payment-method-form-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .payment-method-form-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .payment-method-form-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .payment-method-form-page .card-body{ padding:28px; }
    .payment-method-form-page label.form-label{
        font-size:.82rem; font-weight:600; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.03em;
    }
    .payment-method-form-page .form-control,
    .payment-method-form-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:10px 14px;
        font-size:.9rem; background:var(--porcelain); color:var(--text);
    }
    .payment-method-form-page .form-control:focus,
    .payment-method-form-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .payment-method-form-page .is-invalid{ border-color:var(--clay)!important; }
    .payment-method-form-page .invalid-feedback{ color:var(--clay); font-size:.8rem; }
    .payment-method-form-page .btn-add{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem;
    }
    .payment-method-form-page .btn-add:hover{ background:var(--gold-light); color:var(--emerald); }
    .payment-method-form-page .btn-secondary{
        border:1px solid var(--line); border-radius:999px; color:var(--text-muted);
        font-size:.87rem; padding:10px 20px; background:#fff; font-weight:600;
    }
    .payment-method-form-page .btn-secondary:hover{ border-color:var(--emerald); color:var(--emerald); }
</style>

<div class="container-fluid payment-method-form-page">

    <div class="mb-3">
        <a href="{{ route('payment-methods.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('payment-methods.update', $paymentMethod) }}" method="POST">
                @csrf
                @method('PUT')
                @include('payment-methods._form')
            </form>
        </div>
    </div>

</div>

@endsection
