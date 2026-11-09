@php
    // $context = 'client' ou 'property' selon la page qui inclut cette partial
    $context = $context ?? 'client';
@endphp

<style>

    .visit-history{
        --emerald:#1F4739;
        --porcelain:#F6F6F3;
        --gold:#C9A227;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .visit-history table{
        margin-bottom:0;
    }

    .visit-history thead th{
        font-size:.72rem;
        font-weight:700;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        border-bottom:1px solid var(--line);
        padding:10px 12px;
        background:var(--porcelain);
    }

    .visit-history tbody td{
        padding:12px;
        font-size:.86rem;
        color:var(--text);
        vertical-align:middle;
        border-bottom:1px solid var(--line);
    }

    .visit-history tbody tr:last-child td{
        border-bottom:none;
    }

    .visit-history .badge-interest{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.74rem;
        font-weight:700;
    }

    .visit-history .badge-present{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.74rem;
        font-weight:700;
        background:#E4EFE9;
        color:var(--emerald);
    }

    .visit-history .badge-absent{
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.74rem;
        font-weight:700;
        background:#F6E4DD;
        color:var(--clay);
    }

    .visit-history .empty-state{
        text-align:center;
        padding:36px 20px;
        color:var(--text-muted);
    }

    .visit-history .action-icon{
        color:var(--text-muted);
        font-size:.95rem;
        text-decoration:none;
    }

    .visit-history .action-icon:hover{
        color:var(--emerald);
    }

</style>

<div class="visit-history">

    @if($visitReports->isEmpty())

        <div class="empty-state">

            <i class="bi bi-clipboard-x" style="font-size:1.6rem;"></i>

            <p class="mt-2 mb-0">Aucune visite enregistrée pour le moment.</p>

        </div>

    @else

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>
                        <th>Référence RDV</th>

                        @if($context === 'property')
                            <th>Client</th>
                        @endif

                        @if($context === 'client')
                            <th>Bien</th>
                        @endif

                        <th>Agent</th>
                        <th>Date visite</th>
                        <th>Présent</th>
                        <th>Intérêt</th>
                        <th>Relance</th>
                        <th class="text-end">Actions</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach($visitReports as $report)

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

                            @if($context === 'property')
                                <td>{{ $report->appointment->client->full_name }}</td>
                            @endif

                            @if($context === 'client')
                                <td>{{ $report->appointment->property->reference }}</td>
                            @endif

                            <td>{{ $report->appointment->user->name }}</td>

                            <td>{{ \Carbon\Carbon::parse($report->appointment->appointment_date)->format('d/m/Y') }}</td>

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
                                       title="Voir le détail">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                @endcan

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>