@extends('layouts.admin-pro')

@section('page-eyebrow', 'Clients')
@section('page-title', 'Détails du client / prospect')

@section('content')

<style>

    .client-show-page{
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

    .client-show-page .btn-back{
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

    .client-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .client-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .client-show-page .card-body{
        background:var(--porcelain);
        padding:28px;
    }

    .client-show-page label.fw-bold{
        color:var(--text-muted)!important;
        font-size:.78rem;
        text-transform:uppercase;
        letter-spacing:.03em;
        font-weight:600!important;
    }

    .client-show-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        background:#fff;
        color:var(--text);
        font-size:.92rem;
        min-height:44px;
        display:flex;
        align-items:center;
    }

    .client-show-page .badge{
        font-weight:600;
        font-size:.74rem;
        padding:6px 12px;
        border-radius:999px;
    }

    .client-show-page .badge.bg-success{
        background:#2E4F3F!important;
    }

    .client-show-page .badge.bg-warning{
        background:#C9A227!important;
        color:#1F4739!important;
    }

    .client-show-page hr{
        border-color:var(--line);
        opacity:1;
        margin:8px 0 20px;
    }

    .client-show-page h5{
        color:var(--emerald);
        font-weight:700;
        font-size:1rem;
    }

    .client-show-page .card-footer{
        background:#fff;
        border-top:1px solid var(--line);
        padding:18px 24px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }

    .client-show-page .btn-warning{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

    .client-show-page .btn-warning:hover{
        background:var(--gold-light);
    }

    .client-show-page .btn-danger{
        background:var(--clay);
        border:none;
        color:#fff;
        font-weight:700;
        border-radius:999px;
        padding:10px 20px;
    }

</style>

<div class="container-fluid client-show-page">

    <div class="mb-3">

        <a href="{{ route('clients.index') }}"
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
                        Référence
                    </label>

                    <div class="form-control">

                        {{ $client->reference }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Statut
                    </label>

                    <div class="form-control">

                        @if($client->status=='prospect')

                            <span class="badge bg-warning">
                                Prospect
                            </span>

                        @else

                            <span class="badge bg-success">
                                Client
                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Activité
                    </label>

                    <div class="form-control">

                        @if($client->is_active)

                            <span class="badge bg-success">
                                Actif
                            </span>

                        @else

                            <span class="badge bg-secondary">
                                Inactif
                            </span>

                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Nom
                    </label>

                    <div class="form-control">

                        {{ $client->last_name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Prénom
                    </label>

                    <div class="form-control">

                        {{ $client->first_name }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Téléphone
                    </label>

                    <div class="form-control">

                        {{ $client->phone }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Email
                    </label>

                    <div class="form-control">

                        {{ $client->email ?: '-' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Budget
                    </label>

                    <div class="form-control">

                        {{ number_format($client->budget,2,',',' ') }} DH

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Type de bien recherché
                    </label>

                    <div class="form-control">

                        {{ $client->propertyType->name ?? '-' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Ville
                    </label>

                    <div class="form-control">

                        {{ $client->city ?: '-' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Source du prospect
                    </label>

                    <div class="form-control">

                        @if($client->clientSource)
                            <span class="badge" style="background-color:{{ $client->clientSource->color }}; color:#fff;">
                                {{ $client->clientSource->name }}
                            </span>
                        @else
                            -
                        @endif

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Dernier contact
                    </label>

                    <div class="form-control">

                        {{ $client->last_contact_at?->format('d/m/Y') ?? '-' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Commercial
                    </label>

                    <div class="form-control">

                        {{ $client->assignedTo->name ?? '-' }}

                    </div>

                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold">
                        Adresse
                    </label>

                    <div class="form-control"
                         style="min-height:80px;align-items:flex-start;padding-top:12px;">

                        {{ $client->address ?: 'Aucune adresse renseignée.' }}

                    </div>

                </div>

                <div class="col-md-12 mb-4">

                    <label class="fw-bold">
                        Notes
                    </label>

                    <div class="form-control"
                         style="min-height:120px;align-items:flex-start;padding-top:12px;">

                        {{ $client->notes ?: 'Aucune note.' }}

                    </div>

                </div>

                {{-- Champs personnalisés --}}

                @if($client->fieldValues && $client->fieldValues->count())

                <div class="col-12">

                    <hr>

                    <h5 class="mb-4">

                        Champs personnalisés

                    </h5>

                </div>

                @foreach($client->fieldValues as $fieldValue)

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">

                        {{ $fieldValue->clientField->name ?? '-' }}

                    </label>

                    <div class="form-control">

                        {{ $fieldValue->value ?: '-' }}

                    </div>

                </div>

                @endforeach

                @endif

                <div class="col-12">

                    <hr>

                    <h5 class="mb-4">

                        Informations système

                    </h5>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Créé par
                    </label>

                    <div class="form-control">

                        {{ $client->creator->name ?? '-' }}

                    </div>

                </div>

                <div class="col-md-6 mb-4">

                    <label class="fw-bold">
                        Date de création
                    </label>

                    <div class="form-control">

                        {{ $client->created_at->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-md-6">

                    <label class="fw-bold">
                        Dernière modification
                    </label>

                    <div class="form-control">

                        {{ $client->updated_at->format('d/m/Y H:i') }}

                    </div>

                </div>

            </div>

        </div>
        {{-- Historique des visites --}}

        <div class="card-body border-top" style="background:#fff;">

            <h5 class="mb-3">
                Historique des visites
            </h5>

            @include('visit-reports._history', ['context' => 'client'])

        </div>

        {{-- Notes internes --}}
        <div class="card-body border-top" style="background:#fff;">
            @include('components.notes-section', ['noteable' => $client, 'type' => 'client'])
        </div>
        <div class="card-footer">

            @can('clients.edit')

            <a href="{{ route('clients.edit',$client) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil-square"></i>

                Modifier

            </a>

            @endcan

            @can('clients.delete')

            <form action="{{ route('clients.destroy',$client) }}"
                  method="POST">

                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Supprimer ce client ?')">

                    <i class="bi bi-trash"></i>

                    Supprimer

                </button>

            </form>

            @endcan

        </div>

    </div>

</div>

@endsection