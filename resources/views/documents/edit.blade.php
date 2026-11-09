@extends('layouts.admin-pro')

@section('page-eyebrow', 'Gestion documentaire')
@section('page-title', 'Modifier le document')

@section('content')

<style>
    .form-page{ --emerald:#1F4739; --gold:#C9A227; --line:#E4E4DE; --porcelain:#F6F6F3; }
    .form-page .card{ border:1px solid var(--line); border-radius:14px; border-left:3px solid var(--gold); }
    .form-page .form-control, .form-page .form-select{ border:1px solid var(--line); border-radius:10px; background:var(--porcelain); }
    .form-page .form-control:focus, .form-page .form-select:focus{ border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff; }
    .form-page .btn-back{ color:#6B756E; font-weight:600; text-decoration:none; }
    .form-page .btn-back:hover{ color:var(--emerald); }
    .form-page .btn-primary{ background:var(--gold); border:none; color:var(--emerald); font-weight:700; border-radius:999px; padding:10px 22px; }
</style>

<div class="container-fluid form-page">
    <div class="mb-3">
        <a href="{{ route('documents.index') }}" class="btn-back"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <div class="card">
        <div class="card-body p-4">
            <div class="mb-3">
                <span style="font-family:'Space Mono',monospace; font-size:.7rem; color:#6B756E;">Référence</span>
                <div class="fw-bold" style="color:var(--emerald); font-family:'Space Grotesk',sans-serif;">{{ $document->reference }}</div>
            </div>
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form action="{{ route('documents.update', $document) }}" method="POST" enctype="multipart/form-data">
                @include('documents._form')
            </form>
        </div>
    </div>
</div>

@endsection
