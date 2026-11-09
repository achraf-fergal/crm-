@extends('layouts.admin-pro')
@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Types de biens')
@section('content')

<style>

    .property-types-page{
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

    .property-types-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .property-types-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .property-types-page .btn-add-new{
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

    .property-types-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .property-types-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .property-types-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .property-types-page .form-control,
    .property-types-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .property-types-page .form-control:focus,
    .property-types-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .property-types-page .btn-filter{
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

    .property-types-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .property-types-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .property-types-page table{
        margin:0;
    }

    .property-types-page thead{
        background:var(--porcelain);
    }

    .property-types-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .property-types-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .property-types-page tbody tr:hover{
        background:var(--porcelain);
    }

    .property-types-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .property-types-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .property-types-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .property-types-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .property-types-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .property-types-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .property-types-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid property-types-page">


<div class="toolbar">

    @can('property-types.create')

    <a href="{{ route('property-types.create') }}"
       class="btn-add-new">

        <i class="bi bi-plus-circle"></i>
        Nouveau type

    </a>

    @endcan

</div>


<div class="filters-card">

<form method="GET"
      action="{{ route('property-types.index') }}"
      class="row g-3 align-items-end">

    <div class="col-md-10">
        <label>Recherche</label>
        <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Rechercher un type..."
            value="{{ request('search') }}">
    </div>

    <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn-filter flex-fill">
            <i class="bi bi-funnel"></i>
        </button>
        <a href="{{ route('property-types.index') }}" class="btn-filter flex-fill text-center">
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

    <th>#</th>
    <th>Nom</th>
    <th>Description</th>
    <th>Statut</th>
    <th class="text-center" width="150">Actions</th>

</tr>

</thead>

<tbody>
@forelse($propertyTypes as $propertyType)

<tr>

    <td>

        {{ $propertyType->id }}

    </td>

    <td>

        <strong>

            {{ $propertyType->name }}

        </strong>

    </td>

    <td>

        {{ Str::limit($propertyType->description,60) }}

    </td>

    <td>

        @if($propertyType->status)

            <span class="badge bg-success">Actif</span>

        @else

            <span class="badge bg-danger">Inactif</span>

        @endif

    </td>

    <td class="text-center">

        <div class="d-inline-flex gap-1">

            @can('property-types.view')

            <a href="{{ route('property-types.show',$propertyType) }}"
               class="btn btn-info btn-sm"
               title="Voir">

                <i class="bi bi-eye"></i>

            </a>

            @endcan

            @can('property-types.edit')

            <a href="{{ route('property-types.edit',$propertyType) }}"
               class="btn btn-warning btn-sm"
               title="Modifier">

                <i class="bi bi-pencil-square"></i>

            </a>

            @endcan

            @can('property-types.delete')

            <form action="{{ route('property-types.destroy',$propertyType) }}"
                  method="POST"
                  class="d-inline">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Supprimer ce type ?')"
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

    <td colspan="5" class="text-center py-5">

        <i class="bi bi-inbox fs-2 d-block mb-2"></i>

        Aucun type trouvé.

    </td>

</tr>
@endforelse

</tbody>

</table>

</div>

</div>

@if($propertyTypes->hasPages())

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

    <div class="text-muted small">

        Affichage de

        <strong>{{ $propertyTypes->firstItem() }}</strong>

        à

        <strong>{{ $propertyTypes->lastItem() }}</strong>

        sur

        <strong>{{ $propertyTypes->total() }}</strong>

        types

    </div>

    <div>

        {{ $propertyTypes->links() }}

    </div>

</div>

@endif

</div>

@endsection
