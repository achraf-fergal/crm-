
@extends('layouts.admin-pro')

@section('page-eyebrow', 'Catalogue')
@section('page-title', 'Détails du type de bien')

@section('content')

<style>

.property-type-show-page{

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

.property-type-show-page .btn-back{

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

.property-type-show-page .btn-back:hover{

    color:var(--emerald);
    border-bottom-color:var(--gold);

}

.property-type-show-page .card{

    border:1px solid var(--line);
    border-left:3px solid var(--gold);
    border-radius:14px;
    overflow:hidden;

}

.property-type-show-page .card-body{

    padding:28px;

}

.property-type-show-page label{

    font-size:.78rem;
    font-weight:600;
    color:var(--text-muted)!important;
    text-transform:uppercase;
    margin-bottom:6px;
    display:inline-block;

}

.property-type-show-page .form-control{

    border:1px solid var(--line);
    border-radius:10px;
    background:var(--porcelain);
    color:var(--text);

}

.property-type-show-page .badge{

    border-radius:999px;
    font-weight:600;

}

.property-type-show-page .badge.bg-success{

    background:#2E4F3F!important;

}

.property-type-show-page .badge.bg-danger{

    background:#8C3F2C!important;

}

.property-type-show-page .card-footer{

    background:#fff;
    border-top:1px solid var(--line);
    padding:18px 28px;

}

.property-type-show-page .btn-edit{

    background:var(--gold);
    color:var(--emerald);
    border:none;
    border-radius:999px;
    padding:10px 20px;
    font-weight:700;

}

.property-type-show-page .btn-edit:hover{

    background:var(--gold-light);

}

.property-type-show-page .btn-remove{

    background:#fff;
    color:var(--clay);
    border:1px solid #E3BBAC;
    border-radius:999px;
    padding:10px 20px;
    font-weight:700;

}

.property-type-show-page .btn-remove:hover{

    background:var(--clay);
    color:#fff;

}

.parameter-card{

    border:1px solid #E4E4DE;
    border-radius:12px;
    padding:18px;
    background:#FAFAF8;

}

.parameter-table th{

    background:#F6F6F3;
    color:#1F4739;
    font-weight:600;

}

.parameter-table td{

    vertical-align:middle;

}

</style>

<div class="container-fluid property-type-show-page">

    <div class="mb-3">

        <a href="{{ route('property-types.index') }}" class="btn-back">

            <i class="bi bi-arrow-left"></i>

            Retour à la liste

        </a>

    </div>

    <div class="card">

        <div class="card-body">

            <div class="row">

                <div class="col-md-6 mb-4">

                    <label>ID</label>

                    <div class="form-control">
                        {{ $propertyType->id }}
                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label>Nom</label>

                    <div class="form-control">
                        {{ $propertyType->name }}
                    </div>

                </div>

                <div class="col-12 mb-4">

                    <label>Description</label>

                    <div class="form-control" style="min-height:100px">

                        {{ $propertyType->description ?: 'Aucune description.' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label>Statut</label>

                    <div>

                        @if($propertyType->status)

                            <span class="badge bg-success fs-6">
                                Actif
                            </span>

                        @else

                            <span class="badge bg-danger fs-6">
                                Inactif
                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label>Date de création</label>

                    <div class="form-control">
                        {{ $propertyType->created_at->format('d/m/Y H:i') }}
                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label>Dernière modification</label>

                    <div class="form-control">
                        {{ $propertyType->updated_at->format('d/m/Y H:i') }}
                    </div>

                </div>

                <!-- Paramètres spécifiques -->

                <div class="col-12 mt-3">

                    <label>Paramètres spécifiques</label>

                    <div class="parameter-card">

                        @if(!empty($propertyType->fields))

                            <div class="table-responsive">

                                <table class="table table-bordered parameter-table mb-0">

                                    <thead>

                                        <tr>

                                            <th style="width:50%">Nom du paramètre</th>

                                            <th>Type</th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        @foreach($propertyType->fields as $name => $type)

                                            <tr>

                                                <td>{{ $name }}</td>

                                                <td>

                                                    @switch($type)

                                                        @case('text')
                                                            Texte
                                                            @break

                                                        @case('integer')
                                                            Nombre entier
                                                            @break

                                                        @case('decimal')
                                                            Nombre décimal
                                                            @break

                                                        @case('boolean')
                                                            Oui / Non
                                                            @break

                                                        @case('select')
                                                            Liste déroulante
                                                            @break

                                                        @default
                                                            {{ $type }}

                                                    @endswitch

                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>

                            </div>

                        @else

                            <div class="text-muted">

                                Aucun paramètre spécifique.

                            </div>

                        @endif

                    </div>

                </div>

            </div>

        </div>

        <div class="card-footer d-flex gap-2">

            @can('property-types.edit')

                <a href="{{ route('property-types.edit',$propertyType) }}"
                   class="btn btn-edit">

                    <i class="bi bi-pencil-square"></i>

                    Modifier

                </a>

            @endcan

            @can('property-types.delete')

                <form action="{{ route('property-types.destroy',$propertyType) }}"
                      method="POST">

                    @csrf
                    @method('DELETE')

                    <button class="btn btn-remove"
                            onclick="return confirm('Supprimer ce type de bien ?')">

                        <i class="bi bi-trash"></i>

                        Supprimer

                    </button>

                </form>

            @endcan

        </div>

    </div>

</div>

@endsection

