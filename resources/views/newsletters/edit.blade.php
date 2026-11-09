@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Modifier la newsletter')
@section('content')

<style>
    .newsletter-form-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .newsletter-form-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .newsletter-form-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .newsletter-form-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .newsletter-form-page .card-body{ padding:28px; }
    .newsletter-form-page label.form-label{
        font-size:.82rem; font-weight:600; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.03em;
    }
    .newsletter-form-page .form-control,
    .newsletter-form-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:10px 14px;
        font-size:.9rem; background:var(--porcelain); color:var(--text);
    }
    .newsletter-form-page .form-control:focus,
    .newsletter-form-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .newsletter-form-page .is-invalid{ border-color:var(--clay)!important; }
    .newsletter-form-page .invalid-feedback{ color:var(--clay); font-size:.8rem; }
</style>

<div class="container-fluid newsletter-form-page">

    <div class="mb-3">
        <a href="{{ route('newsletters.index') }}" class="btn-back">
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

            <form action="{{ route('newsletters.update', $newsletter) }}" method="POST">
                @csrf
                @method('PUT')
                @include('newsletters._form')
            </form>
        </div>
    </div>

</div>

@endsection
