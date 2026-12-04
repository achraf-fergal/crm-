@extends('layouts.admin-pro')

@section('page-eyebrow', 'Comptes rendus de visite')
@section('page-title', 'Détails du compte rendu')

@section('content')

<style>

    .visit-report-show-page{
        --emerald:#1F4739;
        --porcelain:#F6F6F3;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .visit-report-show-page .btn-back{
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

    .visit-report-show-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .visit-report-show-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .visit-report-show-page .card-body{
        padding:28px;
    }

    .visit-report-show-page .info-label{
        font-size:.78rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
        margin-bottom:4px;
    }

    .visit-report-show-page .info-value{
        font-size:.95rem;
        color:var(--text);
        margin-bottom:18px;
    }

    .visit-report-show-page .badge-interest{
        display:inline-block;
        padding:5px 14px;
        border-radius:999px;
        font-size:.8rem;
        font-weight:700;
    }

    .visit-report-show-page .badge-present{
        display:inline-block;
        padding:5px 14px;
        border-radius:999px;
        font-size:.8rem;
        font-weight:700;
        background:#E4EFE9;
        color:var(--emerald);
    }

    .visit-report-show-page .badge-absent{
        display:inline-block;
        padding:5px 14px;
        border-radius:999px;
        font-size:.8rem;
        font-weight:700;
        background:#F6E4DD;
        color:var(--clay);
    }

    .visit-report-show-page hr{
        border-color:var(--line);
        opacity:1;
        margin:8px 0 20px;
    }

    .visit-report-show-page h5{
        color:var(--emerald);
        font-weight:700;
        font-size:1rem;
    }

    .visit-report-show-page .btn-edit{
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
        gap:6px;
    }

    .visit-report-show-page .btn-edit:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

</style>

<div class="container-fluid visit-report-show-page">

    <div class="mb-3">

        <a href="{{ route('visit-reports.index') }}"
           class="btn-back">

            <i class="bi bi-arrow-left"></i>

            Retour à la liste

        </a>

    </div>

    <div class="card">

        <div class="card-body">

            <h5 class="mb-3">
                Rendez-vous concerné
            </h5>

            <div class="row">

                <div class="col-md-4">
                    <div class="info-label">Référence</div>
                    <div class="info-value">{{ $visitReport->appointment->reference }}</div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Client</div>
                    <div class="info-value">{{ $visitReport->appointment->client->full_name }}</div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Bien</div>
                    <div class="info-value">{{ $visitReport->appointment->property->reference }}</div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Agent</div>
                    <div class="info-value">{{ $visitReport->appointment->user->name }}</div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Date du RDV</div>
                    <div class="info-value">
                        {{ \Carbon\Carbon::parse($visitReport->appointment->appointment_date)->format('d/m/Y') }}
                    </div>
                </div>

            </div>

            <hr>

            <h5 class="mb-3">
                Compte rendu
            </h5>

            <div class="row">

                <div class="col-md-4">
                    <div class="info-label">Client présent</div>
                    <div class="info-value">
                        @if($visitReport->client_present)
                            <span class="badge-present">Oui</span>
                        @else
                            <span class="badge-absent">Non</span>
                        @endif
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Niveau d'intérêt</div>
                    <div class="info-value">

                        @php
                            $interestColors = [
                                'Très intéressé' => ['bg' => '#E4EFE9', 'color' => '#1F4739'],
                                'Intéressé'       => ['bg' => '#FBF1D6', 'color' => '#8A6D1A'],
                                'À réfléchir'     => ['bg' => '#F2EDE2', 'color' => '#6B756E'],
                                'Pas intéressé'   => ['bg' => '#F6E4DD', 'color' => '#B5533C'],
                            ];
                            $ic = $interestColors[$visitReport->interest_level] ?? ['bg' => '#F2EDE2', 'color' => '#6B756E'];
                        @endphp

                        <span class="badge-interest" style="background:{{ $ic['bg'] }}; color:{{ $ic['color'] }};">
                            {{ $visitReport->interest_level }}
                        </span>

                    </div>
                </div>

                <div class="col-md-4">
                    <div class="info-label">Date de relance</div>
                    <div class="info-value">
                        {{ $visitReport->follow_up_date ? $visitReport->follow_up_date->format('d/m/Y') : '—' }}
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="info-label">Prochaine action</div>
                    <div class="info-value">{{ $visitReport->next_action ?: '—' }}</div>
                </div>

                <div class="col-md-12">
                    <div class="info-label">Commentaires</div>
                    <div class="info-value">{{ $visitReport->comments ?: '—' }}</div>
                </div>

            </div>

            <hr>

            <div class="d-flex justify-content-end gap-2">

                @can('transactions.create')
                    @if(in_array($visitReport->interest_level, ['Très intéressé', 'Intéressé']) && ! $visitReport->appointment->transaction)

                        <a href="{{ route('transactions.create', [
                            'appointment_id' => $visitReport->appointment_id,
                            'client_id' => $visitReport->appointment->client_id,
                            'property_id' => $visitReport->appointment->property_id,
                        ]) }}"
                           class="btn-edit"
                           style="background:var(--emerald); color:#fff;">

                            <i class="bi bi-receipt"></i>

                            Créer une transaction

                        </a>

                    @endif
                @endcan

                <a href="{{ route('visit-reports.edit', $visitReport) }}"
                   class="btn-edit">

                    <i class="bi bi-pencil"></i>

                    Modifier

                </a>

            </div>

        </div>

    </div>

</div>

@endsection