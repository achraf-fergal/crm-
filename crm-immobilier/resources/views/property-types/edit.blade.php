@extends('layouts.admin-pro')
@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Modifier le type de bien')
@section('content')

<style>

    .property-type-form-page{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --card:#FFFFFF;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .property-type-form-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        text-decoration:none;
        padding:6px 2px;
        border-bottom:1px solid transparent;
    }

    .property-type-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .property-type-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .property-type-form-page .card-body{
        padding:28px;
    }

    .property-type-form-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    .property-type-form-page .form-control,
    .property-type-form-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .property-type-form-page .form-control:focus,
    .property-type-form-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .property-type-form-page .is-invalid{
        border-color:var(--clay) !important;
    }

    .property-type-form-page .invalid-feedback{
        color:var(--clay);
        font-size:.8rem;
    }

    .property-type-form-page .btn-save{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .property-type-form-page .btn-save:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

</style>

<div class="container-fluid property-type-form-page">

    <div class="mb-3">
        <a href="{{ route('property-types.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <form action="{{ route('property-types.update',$propertyType) }}"
                  method="POST">

                @csrf
                @method('PUT')

                @include('property-types.form')

            </form>

        </div>

    </div>

</div>

@endsection