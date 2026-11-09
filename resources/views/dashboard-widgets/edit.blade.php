@extends('layouts.admin-pro')

@section('page-eyebrow', 'Configuration')
@section('page-title', 'Modifier le widget')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-4">Modifier le widget</h5>
            <form action="{{ route('dashboard-widgets.update', $dashboardWidget) }}" method="POST">
                @csrf
                @method('PUT')
                @include('dashboard-widgets.form', ['widget' => $dashboardWidget])
            </form>
        </div>
    </div>
</div>
@endsection
