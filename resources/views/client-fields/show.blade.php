@extends('layouts.admin-pro')

@section('page-eyebrow', 'Paramétrage')
@section('page-title', 'Détails du champ personnalisé')

@section('content')

<style>

    .client-field-show-page{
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

    .client-field-show-page .btn-back{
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

    .client-field-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .client-field-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .client-field-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .client-field-show-page label.fw-bold{
        color:var(--text-muted)!important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600!important;
    }

    .client-field-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .client-field-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
    }

    .client-field-show-page .badge.bg-success{
        background:#2E4F3F!important;
    }

    .client-field-show-page .badge.bg-danger{
        background:#8C3F2C!important;
    }

    .client-field-show-page .badge.bg-warning{
        background:#C9A227!important;
        color:#1F4739!important;
    }

    .client-field-show-page .badge.bg-info{
        background:#0dcaf0!important;
        color:#fff;
    }

    .client-field-show-page .badge.bg-primary{
        background:#0d6efd!important;
    }

    .client-field-show-page .badge.bg-secondary{
        background:#6c757d!important;
    }

    .client-field-show-page .card-footer{
        background:#fff;
        border-top:1px solid var(--line);
        padding:18px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .client-field-show-page .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

    .client-field-show-page .btn-warning:hover{
        background:var(--gold-light);
    }

    .client-field-show-page .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

</style>

<div class="container-fluid client-field-show-page">

    <div class="mb-3">

        <a href="{{ route('client-fields.index') }}"
           class="btn-back">

            <i class="bi bi-arrow-left"></i>

            Retour à la liste

        </a>

    </div>

    <div class="card">

        <div class="card-body">

            <div class="row">
                                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Nom
                    </label>

                    <div class="form-control">

                        {{ $clientField->name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Slug
                    </label>

                    <div class="form-control">

                        {{ $clientField->slug }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Type
                    </label>

                    <div class="form-control">

                        @switch($clientField->type)

                            @case('text')
                                <span class="badge bg-primary">
                                    Texte
                                </span>
                            @break

                            @case('textarea')
                                <span class="badge bg-info">
                                    Zone de texte
                                </span>
                            @break

                            @case('number')
                                <span class="badge bg-warning">
                                    Nombre
                                </span>
                            @break

                            @case('date')
                                <span class="badge bg-secondary">
                                    Date
                                </span>
                            @break

                            @case('email')
                                <span class="badge bg-success">
                                    Email
                                </span>
                            @break

                            @case('phone')
                                <span class="badge bg-dark">
                                    Téléphone
                                </span>
                            @break

                            @case('select')
                                <span class="badge bg-primary">
                                    Liste déroulante
                                </span>
                            @break

                            @case('checkbox')
                                <span class="badge bg-success">
                                    Case à cocher
                                </span>
                            @break

                            @default

                                {{ $clientField->type }}

                        @endswitch

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Obligatoire
                    </label>

                    <div class="form-control">

                        @if($clientField->required)

                            <span class="badge bg-success">

                                Oui

                            </span>

                        @else

                            <span class="badge bg-secondary">

                                Non

                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Statut
                    </label>

                    <div class="form-control">

                        @if($clientField->status)

                            <span class="badge bg-success">

                                Actif

                            </span>

                        @else

                            <span class="badge bg-danger">

                                Inactif

                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Ordre d'affichage
                    </label>

                    <div class="form-control">

                        {{ $clientField->sort_order }}

                    </div>

                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold">
                        Options
                    </label>

                    <div class="form-control"
                         style="min-height:120px;align-items:flex-start;padding-top:12px;">

                        @if($clientField->type=='select')

                            @if(!empty($clientField->options))

                                @foreach($clientField->options as $option)

                                    • {{ $option }}<br>

                                @endforeach

                            @else

                                Aucune option.

                            @endif

                        @else

                            Ce type de champ ne possède pas d'options.

                        @endif

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold">
                        Créé le
                    </label>

                    <div class="form-control">

                        {{ $clientField->created_at->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold">
                        Dernière modification
                    </label>

                    <div class="form-control">

                        {{ $clientField->updated_at->format('d/m/Y H:i') }}

                    </div>

                </div>

            </div>

        </div>
                <div class="card-footer">

            @can('client-fields.edit')

            <a href="{{ route('client-fields.edit', $clientField) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil-square"></i>

                Modifier

            </a>

            @endcan


            @can('client-fields.delete')

            <form action="{{ route('client-fields.destroy', $clientField) }}"
                  method="POST">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Supprimer ce champ personnalisé ?')">

                    <i class="bi bi-trash"></i>

                    Supprimer

                </button>

            </form>

            @endcan

        </div>

    </div>

</div>

@endsection