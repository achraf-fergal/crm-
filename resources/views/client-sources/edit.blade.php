@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Modifier la source de prospect')
@section('content')

<style>
    .client-source-form-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .client-source-form-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .client-source-form-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .client-source-form-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .client-source-form-page .card-body{ padding:28px; }
    .client-source-form-page label.form-label{
        font-size:.82rem; font-weight:600; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.03em;
    }
    .client-source-form-page .form-control,
    .client-source-form-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:10px 14px;
        font-size:.9rem; background:var(--porcelain); color:var(--text);
    }
    .client-source-form-page .form-control:focus,
    .client-source-form-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .client-source-form-page .is-invalid{ border-color:var(--clay)!important; }
    .client-source-form-page .invalid-feedback{ color:var(--clay); font-size:.8rem; }
    .client-source-form-page .btn-add{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem;
    }
    .client-source-form-page .btn-add:hover{ background:var(--gold-light); color:var(--emerald); }
    .client-source-form-page .btn-secondary{
        border:1px solid var(--line); border-radius:999px; color:var(--text-muted);
        font-size:.87rem; padding:10px 20px; background:#fff; font-weight:600;
    }
    .client-source-form-page .btn-secondary:hover{ border-color:var(--emerald); color:var(--emerald); }
</style>

<div class="container-fluid client-source-form-page">

    <div class="mb-3">
        <a href="{{ route('client-sources.index') }}" class="btn-back">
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

            <form action="{{ route('client-sources.update', $clientSource) }}" method="POST">
                @csrf
                @method('PUT')
                @include('client-sources._form')
            </form>
        </div>
    </div>

</div>

@endsection
