@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration')
@section('page-title', 'Nouveau widget')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-4">Créer un widget</h5>
            <form action="{{ route('dashboard-widgets.store') }}" method="POST">
                @csrf
                @include('dashboard-widgets.form', ['widget' => null])
            </form>
        </div>
    </div>
</div>
@endsection
