@extends('layouts.admin-pro')

@section('page-eyebrow', 'Mes Projets')
@section('page-title', 'Créer un projet')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h4 mb-1">Nouveau projet immobilier</h2>
            <p class="text-muted mb-0">Après l’enregistrement, vous pourrez configurer une ou plusieurs connexions Maquette.</p>
        </div>
        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">Retour à Mes Projets</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Vérifiez les informations saisies.</strong>
            <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="{{ route('commercial.projects.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('projects.form')
            </form>
        </div>
    </div>
</div>
@endsection
