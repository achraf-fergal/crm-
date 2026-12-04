@extends('layouts.admin-pro')

@section('page-eyebrow', 'Rendez-vous')
@section('page-title', 'Gestion des rendez-vous')

@section('content')

<style>

    .appointments-index-page{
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

    .appointments-index-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .appointments-index-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .appointments-index-page .btn-calendar{
        border:1px solid var(--emerald);
        color:var(--emerald);
        background:#fff;
        font-weight:600;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }

    .appointments-index-page .btn-calendar:hover{
        background:var(--porcelain);
        color:var(--emerald);
    }

    .appointments-index-page .btn-add-new{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
    }

    .appointments-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .appointments-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .appointments-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .appointments-index-page .form-control,
    .appointments-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .appointments-index-page .form-control:focus,
    .appointments-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .appointments-index-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
    }

    .appointments-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .appointments-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .appointments-index-page table{
        margin:0;
    }

    .appointments-index-page thead{
        background:var(--porcelain);
    }

    .appointments-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .appointments-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .appointments-index-page tbody tr:hover{
        background:var(--porcelain);
    }

    .appointments-index-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .appointments-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .appointments-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .appointments-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .appointments-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .appointments-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .appointments-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid appointments-index-page">


<div class="toolbar">

    @can('appointments.create')

    <a href="{{ route('appointments.calendar') }}"
       class="btn-calendar">

        <i class="bi bi-calendar3"></i>
        Calendrier

    </a>

    <a href="{{ route('appointments.create') }}"
       class="btn-add-new">

        <i class="bi bi-calendar-plus"></i>
        Nouveau rendez-vous

    </a>

    @endcan

</div>


<div class="filters-card">

<form method="GET"
      class="row g-3 align-items-end">

    <div class="col-md-3">
        <label>Recherche</label>
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Référence ou client"
            value="{{ request('search') }}">
    </div>

    <div class="col-md-2">
        <label>Statut</label>
        <select name="status" class="form-select">
            <option value="">Tous</option>
            <option value="Planifié" @selected(request('status')=='Planifié')>Planifié</option>
            <option value="Confirmé" @selected(request('status')=='Confirmé')>Confirmé</option>
            <option value="Effectué" @selected(request('status')=='Effectué')>Effectué</option>
            <option value="Reporté" @selected(request('status')=='Reporté')>Reporté</option>
            <option value="Annulé" @selected(request('status')=='Annulé')>Annulé</option>
        </select>
    </div>

    @if($commercials->isNotEmpty())
    <div class="col-md-2">
        <label>Commercial</label>
        <select name="commercial_id" class="form-select">
            <option value="">Tous</option>
            @foreach($commercials as $commercial)
                <option value="{{ $commercial->id }}" @selected((string) request('commercial_id') === (string) $commercial->id)>
                    {{ $commercial->name }}
                </option>
            @endforeach
        </select>
    </div>
    @endif

    <div class="col-md-2">
        <label>Date début</label>
        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
    </div>

    <div class="col-md-2">
        <label>Date fin</label>
        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
    </div>

    <div class="col-md-{{ $commercials->isNotEmpty() ? '1' : '3' }} d-flex gap-2">
        <button type="submit" class="btn-filter flex-fill">
            <i class="bi bi-funnel"></i>
        </button>
        <a href="{{ route('appointments.index') }}" class="btn-filter flex-fill text-center">
            <i class="bi bi-x-circle"></i>
        </a>
    </div>

</form>

</div>

<div class="table-card">

<div class="table-responsive">

<table class="table">

<thead>

<tr>

    <th>Référence</th>
    <th>Client</th>
    <th>Bien</th>
    <th>Agent</th>
    <th>Date</th>
    <th>Heure</th>
    <th>Statut</th>
    <th class="text-center" width="150">Actions</th>

</tr>

</thead>

<tbody>
@forelse($appointments as $appointment)

<tr>

    <td>

        <span class="badge bg-secondary">

            {{ $appointment->reference }}

        </span>

    </td>

    <td>

        <strong>

            {{ $appointment->client->full_name ?? '-' }}

        </strong>

    </td>

    <td>

        {{ $appointment->property->reference ?? '-' }}

    </td>

    <td>

        {{ $appointment->user->name ?? '-' }}

    </td>

    <td>

        {{ $appointment->appointment_date->format('d/m/Y') }}

    </td>

    <td>

        {{ substr($appointment->start_time,0,5) }}

        @if($appointment->end_time)

            - {{ substr($appointment->end_time,0,5) }}

        @endif

    </td>

    <td>

        @switch($appointment->status)

            @case('Planifié')

                <span class="badge bg-secondary">

                    Planifié

                </span>

                @break

            @case('Confirmé')

                <span class="badge bg-primary">

                    Confirmé

                </span>

                @break

            @case('Effectué')

                <span class="badge bg-success">

                    Effectué

                </span>

                @break

            @case('Reporté')

                <span class="badge bg-warning text-dark">

                    Reporté

                </span>

                @break

            @case('Annulé')

                <span class="badge bg-danger">

                    Annulé

                </span>

                @break

        @endswitch

    </td>

    <td class="text-center">

        <div class="d-inline-flex gap-1">

            @can('appointments.view')

            <a href="{{ route('appointments.show',$appointment) }}"
               class="btn btn-info btn-sm"
               title="Voir">

                <i class="bi bi-eye"></i>

            </a>

            @endcan

            @can('appointments.edit')

            <a href="{{ route('appointments.edit',$appointment) }}"
               class="btn btn-warning btn-sm"
               title="Modifier">

                <i class="bi bi-pencil-square"></i>

            </a>

            @endcan

            @can('appointments.delete')

            <form action="{{ route('appointments.destroy',$appointment) }}"
                  method="POST"
                  class="d-inline">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Supprimer ce rendez-vous ?')"
                    title="Supprimer">

                    <i class="bi bi-trash"></i>

                </button>

            </form>

            @endcan

        </div>

    </td>

</tr>

@empty

<tr>

    <td colspan="8" class="text-center py-5">

        <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>

        Aucun rendez-vous trouvé.

    </td>

</tr>
@endforelse

</tbody>

</table>

</div>

</div>

@if($appointments->hasPages())

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

    <div class="text-muted small">

        Affichage de

        <strong>{{ $appointments->firstItem() }}</strong>

        à

        <strong>{{ $appointments->lastItem() }}</strong>

        sur

        <strong>{{ $appointments->total() }}</strong>

        rendez-vous

    </div>

    <div>

        {{ $appointments->links() }}

    </div>

</div>

@endif

</div>

@endsection