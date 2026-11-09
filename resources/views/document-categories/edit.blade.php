@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Modifier la catégorie de document')

@section('content')

<style>
    .form-page{ --emerald:#1F4739; --gold:#C9A227; --line:#E4E4DE; --porcelain:#F6F6F3; }
    .form-page .card{ border:1px solid var(--line); border-radius:14px; border-left:3px solid var(--gold); }
    .form-page .form-control{ border:1px solid var(--line); border-radius:10px; background:var(--porcelain); }
    .form-page .form-control:focus{ border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff; }
    .form-page .btn-back{ color:#6B756E; font-weight:600; text-decoration:none; }
    .form-page .btn-back:hover{ color:var(--emerald); }
    .form-page .btn-primary{ background:var(--gold); border:none; color:var(--emerald); font-weight:700; border-radius:999px; padding:10px 22px; }
</style>

<div class="container-fluid form-page">
    <div class="mb-3">
        <a href="{{ route('document-categories.index') }}" class="btn-back"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <div class="card">
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form action="{{ route('document-categories.update', $documentCategory) }}" method="POST">
                @csrf @method('PUT')
                @include('document-categories._form')
            </form>
        </div>
    </div>
</div>

@endsection
