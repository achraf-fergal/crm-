    @extends('layouts.admin-pro')

    @section('page-eyebrow', 'Rendez-vous')
    @section('page-title', 'Détails du rendez-vous')

    @section('content')

    <style>

    .appointment-show-page{

        --emerald:#1F4739;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --porcelain:#F6F6F3;
        --line:#E4E4DE;
        --text:#1C2420;
        --text-muted:#6B756E;
        --clay:#B5533C;

    }

    .appointment-show-page .btn-back{

        display:inline-flex;
        align-items:center;
        gap:6px;
        text-decoration:none;
        color:var(--text-muted);
        font-weight:600;
        margin-bottom:20px;

    }

    .appointment-show-page .btn-back:hover{

        color:var(--emerald);

    }

    .appointment-show-page .card{

        border:1px solid var(--line);
        border-left:3px solid var(--gold);
        border-radius:14px;

    }

    .appointment-show-page .card-body{

        padding:28px 26px;

    }

    .appointment-show-page .info-block{

        background:var(--porcelain);
        border-radius:10px;
        padding:14px 16px;
        margin-bottom:16px;
        height:100%;

    }

    .appointment-show-page .info-title{

        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        font-weight:700;
        margin-bottom:6px;

    }

    .appointment-show-page .info-value{

        color:var(--text);
        font-size:.95rem;
        font-weight:600;
        margin-bottom:0;

    }

    .appointment-show-page .badge{

        font-size:.75rem;
        padding:6px 12px;
        border-radius:999px;

    }

    </style>

    <div class="container-fluid appointment-show-page">

    <a href="{{ route('appointments.index') }}" class="btn-back">

    <i class="bi bi-arrow-left"></i>

    Retour à la liste

    </a>

    <div class="card">

    <div class="card-body">

    <div class="row">

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Référence

    </div>

    <div class="info-value">

    {{ $appointment->reference }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Statut

    </div>

    <div class="info-value">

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

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Client

    </div>

    <div class="info-value">

    {{ $appointment->client->full_name }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Bien immobilier

    </div>

    <div class="info-value">

    {{ $appointment->property->reference }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Agent

    </div>

    <div class="info-value">

    {{ $appointment->user->name }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Date

    </div>

    <div class="info-value">

    {{ $appointment->appointment_date->format('d/m/Y') }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Heure début

    </div>

    <div class="info-value">

    {{ substr($appointment->start_time,0,5) }}

    </div>

    </div>

    </div>

    <div class="col-md-6">

    <div class="info-block">

    <div class="info-title">

    Heure fin

    </div>

    <div class="info-value">

    {{ $appointment->end_time ? substr($appointment->end_time,0,5) : '-' }}

    </div>

    </div>

    </div>

    <div class="col-md-12">

    <div class="info-block">

    <div class="info-title">

    Notes

    </div>

    <div class="info-value">

    {!! nl2br(e($appointment->notes ?? 'Aucune remarque')) !!}

    </div>

    </div>

    </div>

    </div>
<div class="mt-2">

    @if($appointment->report)

        <div class="info-block" style="background:#E4EFE9;">

            <div class="d-flex justify-content-between align-items-center">

                <div>

                    <div class="info-title">

                        Compte rendu de visite

                    </div>

                    <div class="info-value">

                        @php
                            $interestColors = [
                                'Très intéressé' => ['bg' => '#E4EFE9', 'color' => '#1F4739'],
                                'Intéressé'       => ['bg' => '#FBF1D6', 'color' => '#8A6D1A'],
                                'À réfléchir'     => ['bg' => '#F2EDE2', 'color' => '#6B756E'],
                                'Pas intéressé'   => ['bg' => '#F6E4DD', 'color' => '#B5533C'],
                            ];
                            $ic = $interestColors[$appointment->report->interest_level] ?? ['bg' => '#F2EDE2', 'color' => '#6B756E'];
                        @endphp

                        <span class="badge" style="background:{{ $ic['bg'] }}; color:{{ $ic['color'] }};">
                            {{ $appointment->report->interest_level }}
                        </span>

                    </div>

                </div>

                @can('visit_reports.view')

                    <a href="{{ route('visit-reports.show', $appointment->report) }}"
                       class="btn btn-sm"
                       style="background:var(--emerald); color:#fff; border-radius:999px; padding:8px 16px;">

                        <i class="bi bi-eye"></i>

                        Voir le compte rendu

                    </a>

                @endcan

            </div>

        </div>

    @elseif($appointment->status === 'Effectué')

        <div class="info-block" style="background:#FBF1D6;">

            <div class="d-flex justify-content-between align-items-center">

                <div class="info-value" style="font-weight:600; color:#8A6D1A;">

                    <i class="bi bi-exclamation-circle"></i>

                    Ce rendez-vous a été effectué mais n'a pas encore de compte rendu.

                </div>

                @can('visit_reports.create')

                    <a href="{{ route('visit-reports.create', ['appointment_id' => $appointment->id]) }}"
                       class="btn btn-sm"
                       style="background:var(--gold); color:var(--emerald); border-radius:999px; padding:8px 16px; font-weight:700;">

                        <i class="bi bi-plus-circle"></i>

                        Créer le compte rendu

                    </a>

                @endcan

            </div>

        </div>

    @endif

</div>

    @include('components.notes-section', ['noteable' => $appointment, 'type' => 'appointment'])

    <hr>

    <div class="d-flex justify-content-end gap-2">

    @can('appointments.edit')

    <a href="{{ route('appointments.edit',$appointment) }}"
    class="btn btn-warning">

    <i class="bi bi-pencil-square"></i>

    Modifier

    </a>

    @endcan



    </div>

    </div>

    </div>

    </div>

    @endsection