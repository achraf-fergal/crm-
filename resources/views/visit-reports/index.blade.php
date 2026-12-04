@extends('layouts.admin-pro')

@section('page-eyebrow', 'Comptes rendus de visite')
@section('page-title', 'Comptes rendus de visite')

@section('content')

<style>

    .visit-report-index-page{
        --emerald:#1F4739;
        --porcelain:#F6F6F3;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .visit-report-index-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .visit-report-index-page .card-body{
        padding:24px;
    }

    .visit-report-index-page .btn-add{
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

    .visit-report-index-page .btn-add:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .visit-report-index-page table{
        margin-bottom:0;
    }

    .visit-report-index-page thead th{
        font-size:.75rem;
        font-weight:700;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        border-bottom:1px solid var(--line);
        padding:12px 14px;
        background:var(--porcelain);
    }

    .visit-report-index-page tbody td{
        padding:14px;
        font-size:.88rem;
        color:var(--text);
        vertical-align:middle;
        border-bottom:1px solid var(--line);
    }

    .visit-report-index-page tbody tr:last-child td{
        border-bottom:none;
    }

    .visit-report-index-page .badge-interest{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.76rem;
        font-weight:700;
    }

    .visit-report-index-page .badge-present{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.76rem;
        font-weight:700;
        background:#E4EFE9;
        color:var(--emerald);
    }

    .visit-report-index-page .badge-absent{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.76rem;
        font-weight:700;
        background:#F6E4DD;
        color:var(--clay);
    }

    .visit-report-index-page .action-icon{
        color:var(--text-muted);
        font-size:1rem;
        margin-right:10px;
        text-decoration:none;
    }

    .visit-report-index-page .action-icon:hover{
        color:var(--emerald);
    }

    .visit-report-index-page .action-icon.delete:hover{
        color:var(--clay);
    }

    .visit-report-index-page .empty-state{
        text-align:center;
        padding:50px 20px;
        color:var(--text-muted);
    }
    .visit-report-index-page .filter-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:#fff;
        padding:18px 20px;
        margin-bottom:16px;
    }

    .visit-report-index-page .filter-card label{
        font-size:.75rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
        margin-bottom:4px;
    }

    .visit-report-index-page .filter-card .form-control,
    .visit-report-index-page .filter-card .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.87rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .visit-report-index-page .filter-card .form-control:focus,
    .visit-report-index-page .filter-card .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .visit-report-index-page .btn-filter{
        background:var(--emerald);
        border:none;
        color:#fff;
        font-weight:600;
        border-radius:999px;
        padding:9px 22px;
        font-size:.85rem;
    }

    .visit-report-index-page .btn-filter:hover{
        background:var(--emerald-2, #2A5C4A);
        color:#fff;
    }

    .visit-report-index-page .btn-reset{
        border:1px solid var(--line);
        border-radius:999px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 18px;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
    }

    .visit-report-index-page .btn-reset:hover{
        border-color:var(--clay);
        color:var(--clay);
    }

</style>

<div class="container-fluid visit-report-index-page">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <div></div>

        @can('visit_reports.create')

            <a href="{{ route('visit-reports.create') }}"
               class="btn-add">

                <i class="bi bi-plus-circle"></i>

                Nouveau compte rendu

            </a>

        @endcan

    </div>
{{-- Barre de filtres --}}
    <div class="filter-card">

        <form method="GET"
              action="{{ route('visit-reports.index') }}">

            <div class="row g-3 align-items-end">

                <div class="col-md-3">

                    <label>Recherche</label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="Réf. RDV, client, bien, agent...">

                </div>

                <div class="col-md-2">

                    <label>Niveau d'intérêt</label>

                    <select name="interest_level" class="form-select">

                        <option value="">Tous</option>

                        @foreach(['Très intéressé', 'Intéressé', 'À réfléchir', 'Pas intéressé'] as $level)

                            <option
                                value="{{ $level }}"
                                {{ $interestLevel == $level ? 'selected' : '' }}>
                                {{ $level }}
                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-md-2">

                    <label>Client présent</label>

                    <select name="client_present" class="form-select">

                        <option value="">Tous</option>

                        <option value="1" {{ $clientPresent === '1' ? 'selected' : '' }}>Oui</option>

                        <option value="0" {{ $clientPresent === '0' ? 'selected' : '' }}>Non</option>

                    </select>

                </div>

                <div class="col-md-2">

                    <label>Date de relance</label>

                    <input
                        type="date"
                        name="follow_up_date"
                        class="form-control"
                        value="{{ $followUpDate }}">

                </div>

                <div class="col-md-3 d-flex gap-2">

                    <button type="submit" class="btn-filter flex-fill">
                        <i class="bi bi-funnel"></i>
                    </button>

                    <a href="{{ route('visit-reports.index') }}" class="btn-filter flex-fill text-center text-decoration-none d-inline-flex align-items-center justify-content-center">
                        <i class="bi bi-x-circle"></i>
                    </a>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <div class="card-body">

            @if($reports->isEmpty())

                <div class="empty-state">

                    <i class="bi bi-clipboard-x" style="font-size:2rem;"></i>

                    <p class="mt-2 mb-0">Aucun compte rendu de visite pour le moment.</p>

                </div>

            @else

                <div class="table-responsive">

                    <table class="table">

                        <thead>

                            <tr>
                                <th>Rendez-vous</th>
                                <th>Client</th>
                                <th>Bien</th>
                                <th>Agent</th>
                                <th>Présent</th>
                                <th>Intérêt</th>
                                <th>Relance</th>
                                <th class="text-end">Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            @foreach($reports as $report)

                                @php
                                    $interestColors = [
                                        'Très intéressé' => ['bg' => '#E4EFE9', 'color' => '#1F4739'],
                                        'Intéressé'       => ['bg' => '#FBF1D6', 'color' => '#8A6D1A'],
                                        'À réfléchir'     => ['bg' => '#F2EDE2', 'color' => '#6B756E'],
                                        'Pas intéressé'   => ['bg' => '#F6E4DD', 'color' => '#B5533C'],
                                    ];
                                    $ic = $interestColors[$report->interest_level] ?? ['bg' => '#F2EDE2', 'color' => '#6B756E'];
                                @endphp

                                <tr>

                                    <td>{{ $report->appointment->reference }}</td>

                                    <td>{{ $report->appointment->client->full_name }}</td>

                                    <td>{{ $report->appointment->property->reference }}</td>

                                    <td>{{ $report->appointment->user->name }}</td>

                                    <td>

                                        @if($report->client_present)
                                            <span class="badge-present">Oui</span>
                                        @else
                                            <span class="badge-absent">Non</span>
                                        @endif

                                    </td>

                                    <td>

                                        <span class="badge-interest" style="background:{{ $ic['bg'] }}; color:{{ $ic['color'] }};">
                                            {{ $report->interest_level }}
                                        </span>

                                    </td>

                                    <td>

                                        {{ $report->follow_up_date ? $report->follow_up_date->format('d/m/Y') : '—' }}

                                    </td>

                                    <td class="text-end">

                                        @can('visit_reports.view')

                                            <a href="{{ route('visit-reports.show', $report) }}"
                                               class="action-icon"
                                               title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                        @endcan

                                        @can('visit_reports.edit')

                                            <a href="{{ route('visit-reports.edit', $report) }}"
                                               class="action-icon"
                                               title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                        @endcan

                                        @can('visit_reports.delete')

                                            <form action="{{ route('visit-reports.destroy', $report) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Confirmer la suppression de ce compte rendu ?');">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="action-icon delete border-0 bg-transparent"
                                                        title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>

                                            </form>

                                        @endcan

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <div class="mt-3">
                    {{ $reports->links() }}
                </div>

            @endif

        </div>

    </div>

</div>

@endsection