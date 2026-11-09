@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Modifier le statut de bien')
@section('content')

<style>
    .property-status-form-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .property-status-form-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .property-status-form-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .property-status-form-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .property-status-form-page .card-body{ padding:28px; }
    .property-status-form-page label.form-label{
        font-size:.82rem; font-weight:600; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.03em;
    }
    .property-status-form-page .form-control,
    .property-status-form-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:10px 14px;
        font-size:.9rem; background:var(--porcelain); color:var(--text);
    }
    .property-status-form-page .form-control:focus,
    .property-status-form-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .property-status-form-page .is-invalid{ border-color:var(--clay)!important; }
    .property-status-form-page .invalid-feedback{ color:var(--clay); font-size:.8rem; }
    .property-status-form-page .btn-add{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem;
    }
    .property-status-form-page .btn-add:hover{ background:var(--gold-light); color:var(--emerald); }
    .property-status-form-page .btn-secondary{
        border:1px solid var(--line); border-radius:999px; color:var(--text-muted);
        font-size:.87rem; padding:10px 20px; background:#fff; font-weight:600;
    }
    .property-status-form-page .btn-secondary:hover{ border-color:var(--emerald); color:var(--emerald); }
    .property-status-form-page .code-lock{
        background:#f1f5f9; color:#64748b; cursor:not-allowed;
    }
</style>

<div class="container-fluid property-status-form-page">

    <div class="mb-3">
        <a href="{{ route('property-statuses.index') }}" class="btn-back">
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

            <form action="{{ route('property-statuses.update', $propertyStatus) }}" method="POST">
                @csrf
                @method('PUT')
                @include('property-statuses._form')
            </form>
        </div>
    </div>

</div>

@endsection
