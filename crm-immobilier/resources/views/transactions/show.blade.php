@extends('layouts.admin-pro')

@section('page-eyebrow', 'Transactions')
@section('page-title', 'Détails de la transaction')

@section('content')

<style>

    .transaction-show-page{
        --emerald:#1F4739;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --porcelain:#F6F6F3;
        --line:#E4E4DE;
        --text:#1C2420;
        --text-muted:#6B756E;
        --clay:#B5533C;
    }

    .transaction-show-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        text-decoration:none;
        color:var(--text-muted);
        font-weight:600;
        margin-bottom:20px;
    }

    .transaction-show-page .btn-back:hover{
        color:var(--emerald);
    }

    .transaction-show-page .card{
        border:1px solid var(--line);
        border-left:3px solid var(--gold);
        border-radius:14px;
    }

    .transaction-show-page .card-body{
        padding:28px 26px;
    }

    .transaction-show-page .info-block{
        background:var(--porcelain);
        border-radius:10px;
        padding:14px 16px;
        margin-bottom:16px;
        height:100%;
    }

    .transaction-show-page .info-title{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        font-weight:700;
        margin-bottom:6px;
    }

    .transaction-show-page .info-value{
        color:var(--text);
        font-size:.95rem;
        font-weight:600;
        margin-bottom:0;
    }

    .transaction-show-page .badge{
        font-size:.75rem;
        padding:6px 12px;
        border-radius:999px;
    }

</style>

<div class="container-fluid transaction-show-page">

    <a href="{{ route('transactions.index') }}" class="btn-back">

        <i class="bi bi-arrow-left"></i>

        Retour à la liste

    </a>

    <div class="card">

        <div class="card-body">

            <div class="row">

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Référence</div>
                        <div class="info-value">{{ $transaction->reference }}</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Statut</div>
                        <div class="info-value">

                            @switch($transaction->status)
                                @case('prospect')
                                    <span class="badge bg-secondary">Prospect</span>
                                    @break
                                @case('negociation')
                                    <span class="badge bg-info text-dark">Négociation</span>
                                    @break
                                @case('reservation')
                                    <span class="badge bg-warning text-dark">Réservation</span>
                                    @break
                                @case('contrat_signe')
                                    <span class="badge bg-primary">Contrat signé</span>
                                    @break
                                @case('paiement')
                                    <span class="badge bg-info">Paiement</span>
                                    @break
                                @case('vendu')
                                    <span class="badge bg-success">Vendu</span>
                                    @break
                                @case('annule')
                                    <span class="badge bg-danger">Annulé</span>
                                    @break
                            @endswitch

                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Client</div>
                        <div class="info-value">
                            {{ $transaction->client->full_name ?? '-' }}
                            <span class="badge bg-light text-dark border ms-1">
                                {{ $transaction->client->status ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Bien immobilier</div>
                        <div class="info-value">
                            {{ $transaction->property->reference ?? '-' }}
                            @if($transaction->property && $transaction->property->propertyStatus?->code === 'sold')
                                <span class="badge bg-success ms-1">Vendu</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Agent commercial</div>
                        <div class="info-value">{{ $transaction->user->name ?? '-' }}</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Prix de vente</div>
                        <div class="info-value">{{ number_format($transaction->sale_price, 2, ',', ' ') }} €</div>
                    </div>
                </div>

                @if($transaction->reservation_amount)
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Montant de réservation</div>
                        <div class="info-value">{{ number_format($transaction->reservation_amount, 2, ',', ' ') }} €</div>
                    </div>
                </div>
                @endif

                @if($transaction->contract_signed_at)
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Date de signature du contrat</div>
                        <div class="info-value">{{ $transaction->contract_signed_at->format('d/m/Y') }}</div>
                    </div>
                </div>
                @endif

                @if($transaction->payment_completed_at)
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Date de paiement complet</div>
                        <div class="info-value">{{ $transaction->payment_completed_at->format('d/m/Y') }}</div>
                    </div>
                </div>
                @endif

                @if($transaction->appointment)
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Rendez-vous d'origine</div>
                        <div class="info-value">
                            <a href="{{ route('appointments.show', $transaction->appointment) }}">
                                {{ $transaction->appointment->reference }}
                            </a>
                        </div>
                    </div>
                </div>
                @endif

                @if($transaction->paymentMethod)
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-title">Mode de paiement</div>
                        <div class="info-value">
                            <span class="badge" style="background-color:{{ $transaction->paymentMethod->color }}; color:#fff;">
                                {{ $transaction->paymentMethod->name }}
                            </span>
                        </div>
                    </div>
                </div>
                @endif

                <div class="col-md-12">
                    <div class="info-block">
                        <div class="info-title">Notes</div>
                        <div class="info-value">
                            {!! nl2br(e($transaction->notes ?? 'Aucune remarque')) !!}
                        </div>
                    </div>
                </div>

            </div>

            @include('components.notes-section', ['noteable' => $transaction, 'type' => 'transaction'])

            <hr>

            <div class="d-flex justify-content-end gap-2">

                @can('transactions.edit')

                <a href="{{ route('transactions.edit', $transaction) }}"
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
