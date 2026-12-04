<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $documentTitle }} - {{ $transaction->reference }}</title>
    <style>
        @page {
            margin: 22mm 18mm 22mm 18mm;
            size: a4 portrait;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* Filigrane / Watermark "PROJET — NON SIGNÉ" */
        .watermark {
            position: fixed;
            top: 35%;
            left: -5%;
            width: 110%;
            text-align: center;
            font-size: 42pt;
            font-weight: 900;
            color: rgba(220, 38, 38, 0.07);
            transform: rotate(-35deg);
            text-transform: uppercase;
            letter-spacing: 4px;
            z-index: -1000;
            pointer-events: none;
        }

        /* Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
        }

        .header-table td {
            vertical-align: top;
            padding: 0;
        }

        .company-name {
            font-size: 15pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .company-meta {
            font-size: 8pt;
            color: #64748b;
            line-height: 1.4;
        }

        .doc-meta {
            text-align: right;
            font-size: 8pt;
            color: #475569;
            line-height: 1.4;
        }

        .doc-badge {
            display: inline-block;
            background: #dbeafe;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 7.5pt;
            padding: 2px 7px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            border: 1px solid #bfdbfe;
        }

        /* Document Title */
        .doc-title-container {
            text-align: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #1d4ed8;
            padding: 10px 14px;
            margin-bottom: 18px;
            border-radius: 2px;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 8.5pt;
            color: #64748b;
            margin-top: 3px;
            font-style: italic;
        }

        /* Section Headings */
        h2.section-title {
            font-size: 10pt;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin-top: 14px;
            margin-bottom: 8px;
        }

        /* Tables */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }

        table.data-table th,
        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }

        table.data-table th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 600;
            width: 32%;
            text-align: left;
        }

        table.data-table td {
            color: #0f172a;
        }

        .placeholder-text {
            color: #94a3b8;
            font-style: italic;
        }

        /* Annexe Page (Page finale dédiée aux illustrations 2D et 3D) */
        .annexe-page {
            page-break-before: always;
            page-break-inside: avoid;
        }

        .annexe-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .annexe-badge {
            display: inline-block;
            background: #0f172a;
            color: #ffffff;
            font-size: 7pt;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .annexe-title {
            font-size: 11pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 2px 0;
        }

        .annexe-subtitle {
            font-size: 8pt;
            color: #475569;
        }

        table.annexe-split-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.annexe-split-table td.annexe-half {
            width: 100%;
            padding: 5px 0;
            vertical-align: top;
        }

        .annexe-item-header {
            margin-bottom: 4px;
        }

        .annexe-item-badge {
            display: inline-block;
            background: #2563eb;
            color: #ffffff;
            font-size: 7pt;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 2px;
            text-transform: uppercase;
            margin-right: 4px;
        }

        .annexe-item-title {
            font-size: 8.5pt;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .annexe-image-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px;
            text-align: center;
            height: 305px;
            box-sizing: border-box;
        }

        .annexe-img {
            max-width: 98%;
            max-height: 290px;
            width: auto;
            height: auto;
            display: block;
            margin: 0 auto;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .annexe-placeholder {
            height: 290px;
            border: 1px dashed #cbd5e1;
            background: #ffffff;
            font-size: 9pt;
            color: #94a3b8;
            font-style: italic;
            text-align: center;
            padding-top: 130px;
            box-sizing: border-box;
        }

        .annexe-note {
            font-size: 7pt;
            color: #64748b;
            font-style: italic;
            text-align: center;
            margin-top: 6px;
        }

        /* Disclaimer Box */
        .disclaimer-box {
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            border-left: 3px solid #d97706;
            padding: 8px 10px;
            font-size: 7.5pt;
            color: #92400e;
            line-height: 1.4;
            margin-top: 14px;
            margin-bottom: 14px;
        }

        /* Signatures block */
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .signatures-table td {
            width: 50%;
            vertical-align: top;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }

        .sig-role {
            font-weight: 700;
            font-size: 8.5pt;
            color: #0f172a;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .sig-sub {
            font-size: 7.5pt;
            color: #64748b;
            margin-bottom: 45px;
        }

        .sig-line {
            border-top: 1px dashed #94a3b8;
            padding-top: 3px;
            font-size: 7pt;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>

    {{-- Watermark --}}
    <div class="watermark">PROJET — NON SIGNÉ</div>

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td>
                <div class="company-name">{{ $companyName }}</div>
                <div class="company-meta">
                    @if($companyAddress){{ $companyAddress }}<br>@endif
                    @if($companyPhone)Tél : {{ $companyPhone }}@endif
                    @if($companyEmail) · Email : {{ $companyEmail }}@endif
                    @if($companyIce)<br>ICE : {{ $companyIce }}@endif
                    @if(!empty($companyRc)) · RC : {{ $companyRc }}@endif
                    @if(!empty($companyIf)) · IF : {{ $companyIf }}@endif
                </div>
            </td>
            <td class="doc-meta">
                <span class="doc-badge">Projet de contrat</span><br>
                <strong>Réf. Document :</strong> {{ $documentReference }}<br>
                <strong>Réf. Transaction :</strong> {{ $transaction->reference }}<br>
                <strong>Version :</strong> V{{ $versionNumber ?? 1 }} (Document préparatoire)<br>
                <strong>Date d'émission :</strong> {{ $generatedAt->format('d/m/Y à H:i') }}
            </td>
        </tr>
    </table>

    {{-- Document Title --}}
    <div class="doc-title-container">
        <h1 class="doc-title">PROJET DE CONTRAT D'ACQUISITION</h1>
        <div class="doc-subtitle">Document préparatoire préalable à la signature de l'acte sous seing privé ou notarié</div>
    </div>

    @php
        $sec = 1;
    @endphp

    {{-- Section: Identification de l'Acquéreur --}}
    <h2 class="section-title">{{ $sec++ }}. Identification de l'Acquéreur</h2>
    <table class="data-table">
        <tr>
            <th>Type d'acquéreur</th>
            <td>{{ ($buyer['type'] ?? '') === 'company' ? 'Personne Morale (Société)' : 'Personne Physique (Particulier)' }}</td>
        </tr>
        @if(($buyer['type'] ?? '') === 'company')
            <tr>
                <th>Raison sociale / Société</th>
                <td>{{ $buyer['company_name'] ?? '—' }}</td>
            </tr>
            <tr>
                <th>Représentant légal</th>
                <td>{{ $buyer['representative_name'] ?? '—' }} ({{ $buyer['representative_function'] ?? 'Qualité non spécifiée' }})</td>
            </tr>
        @endif
        <tr>
            <th>Nom et Prénom</th>
            <td><strong>{{ $customer['first_name'] ?? $client?->first_name }} {{ $customer['last_name'] ?? $client?->last_name }}</strong></td>
        </tr>
        @php
            $cinDisplay = $customer['cin'] ?? data_get($inquiry, 'details.identity_documents.cin_number');
        @endphp
        @if(!empty($cinDisplay))
            <tr>
                <th>Numéro CIN / CNI</th>
                <td><strong>{{ $cinDisplay }}</strong></td>
            </tr>
        @endif
        <tr>
            <th>Coordonnées de contact</th>
            <td>
                Email : {{ $customer['email'] ?? $client?->email }}<br>
                Téléphone principal : {{ $customer['phone'] ?? $client?->phone ?? '—' }}
                @if(!empty($customer['secondary_phone']))
                    <br>Téléphone secondaire : {{ $customer['secondary_phone'] }}
                @endif
            </td>
        </tr>
        <tr>
            <th>Adresse de résidence</th>
            <td>
                {{ $customer['address'] ?? $client?->address ?? '—' }}<br>
                {{ $customer['city'] ?? $client?->city ?? '—' }}@if(!empty($customer['country_of_residence'])) ({{ $customer['country_of_residence'] }})@endif
            </td>
        </tr>
    </table>

    {{-- Section: Co-Acquéreur (le cas échéant) --}}
    @if(!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name']))
        <h2 class="section-title">{{ $sec++ }}. Co-Acquéreur Déclaré</h2>
        <table class="data-table">
            <tr>
                <th>Nom et Prénom</th>
                <td><strong>{{ $coAcquirer['first_name'] ?? '' }} {{ $coAcquirer['last_name'] ?? '' }}</strong></td>
            </tr>
            @php
                $coCinDisplay = $coAcquirer['cin_number'] ?? data_get($inquiry, 'details.co_acquirer.cin_number');
            @endphp
            @if(!empty($coCinDisplay))
                <tr>
                    <th>Numéro CIN / CNI</th>
                    <td><strong>{{ $coCinDisplay }}</strong></td>
                </tr>
            @endif
            <tr>
                <th>Coordonnées</th>
                <td>
                    Email : {{ $coAcquirer['email'] ?? '—' }}<br>
                    Téléphone : {{ $coAcquirer['phone'] ?? '—' }}
                </td>
            </tr>
            <tr>
                <th>Déclaration de consentement</th>
                <td>
                    @if(!empty($coAcquirer['consent_declared_by_primary']))
                        Consentement déclaré par le candidat acquéreur principal le {{ isset($coAcquirer['declared_at']) ? \Carbon\Carbon::parse($coAcquirer['declared_at'])->format('d/m/Y') : '—' }}.
                        <br><span style="font-size:7.5pt;color:#64748b;">(À confirmer par signature directe du co-acquéreur)</span>
                    @else
                        Non spécifié
                    @endif
                </td>
            </tr>
        </table>
    @endif

    {{-- Section: Désignation du Bien Immobilier --}}
    <h2 class="section-title">{{ $sec++ }}. Désignation du Bien Immobilier</h2>
    <table class="data-table">
        <tr>
            <th>Référence du bien</th>
            <td><strong>{{ $property->reference }}</strong></td>
        </tr>
        <tr>
            <th>Désignation / Titre</th>
            <td>{{ $property->title }}</td>
        </tr>
        <tr>
            <th>Projet immobilier</th>
            <td>
                <strong>{{ $property->phase?->project?->label ?: $property->phase?->project?->name ?: 'Projet immobilier' }}</strong>
                @if($property->phase?->name)
                    · Phase : {{ $property->phase->name }}
                @endif
            </td>
        </tr>
        <tr>
            <th>Type et Typologie</th>
            <td>{{ $property->propertyType?->name ?? 'Appartement' }}</td>
        </tr>
        <tr>
            <th>Situation / Étage</th>
            <td>Étage {{ $property->floor ?? $property->dynamic_fields['floor'] ?? 'RDC' }}</td>
        </tr>
        <tr>
            <th>Superficie indicative</th>
            <td>{{ number_format((float) $property->surface, 2, ',', ' ') }} m²</td>
        </tr>
        @if(isset($property->dynamic_fields['rooms']))
            <tr>
                <th>Nombre de pièces</th>
                <td>{{ $property->dynamic_fields['rooms'] }} pièces</td>
            </tr>
        @endif
        @if($property->city || $property->address)
            <tr>
                <th>Localisation</th>
                <td>{{ $property->address ? $property->address . ', ' : '' }}{{ $property->city }}</td>
            </tr>
        @endif
        <tr>
            <th>Titre foncier / Référence cadastrale</th>
            <td><span class="placeholder-text">À confirmer par le promoteur avant signature</span></td>
        </tr>
    </table>

    {{-- Section: Conditions Financières Commerciales --}}
    <h2 class="section-title">{{ $sec++ }}. Conditions Financières Convenues</h2>
    <table class="data-table">
        <tr>
            <th>Prix de vente convenu (MAD)</th>
            <td>
                @if($transaction->sale_price && (float)$transaction->sale_price > 0)
                    <strong style="font-size:10.5pt;color:#0f172a;">{{ number_format((float)$transaction->sale_price, 2, ',', ' ') }} MAD</strong>
                @else
                    <span class="placeholder-text">Prix convenu : À confirmer par le promoteur</span>
                @endif
            </td>
        </tr>
        @if($transaction->reservation_amount && (float)$transaction->reservation_amount > 0)
            <tr>
                <th>Acompte / Réservation convenu</th>
                <td>{{ number_format((float)$transaction->reservation_amount, 2, ',', ' ') }} MAD</td>
            </tr>
        @endif
        <tr>
            <th>Mode de financement</th>
            <td>
                @php
                    $financingLabels = [
                        'cash' => 'Fonds propres (Comptant)',
                        'bank_credit' => 'Crédit bancaire',
                        'mixed' => 'Mixte (Fonds propres et crédit bancaire)',
                        'cheque' => 'Paiement par chèque',
                    ];
                @endphp
                {{ $financingLabels[$financing['mode'] ?? ''] ?? ($financing['mode'] ?? 'À convenir avec le promoteur') }}
            </td>
        </tr>
        @php
            $chequeInfo = data_get($inquiry, 'details.cheque_details') ?? [];
        @endphp
        @if(($financing['mode'] ?? '') === 'cheque' || !empty($chequeInfo['cheque_number']))
            <tr>
                <th>Détails du chèque</th>
                <td>
                    @if(!empty($chequeInfo['cheque_number'])) Chèque N° {{ $chequeInfo['cheque_number'] }} @endif
                    @if(!empty($chequeInfo['cheque_bank'])) (Banque : {{ $chequeInfo['cheque_bank'] }}) @endif
                </td>
            </tr>
        @endif
        @if(!empty($financing['bank_name']))
            <tr>
                <th>Organisme bancaire</th>
                <td>{{ $financing['bank_name'] }}</td>
            </tr>
        @endif
        @if(!empty($financing['personal_contribution']))
            <tr>
                <th>Apport personnel estimé</th>
                <td>{{ number_format((float)$financing['personal_contribution'], 2, ',', ' ') }} MAD <span style="font-size:7.5pt;color:#64748b;">(Estimation déclarative client)</span></td>
            </tr>
        @endif
        @if(!empty($financing['estimated_credit']))
            <tr>
                <th>Montant du crédit sollicité</th>
                <td>{{ number_format((float)$financing['estimated_credit'], 2, ',', ' ') }} MAD <span style="font-size:7.5pt;color:#64748b;">(Estimation déclarative client)</span></td>
            </tr>
        @endif
        <tr>
            <th>Modalité de règlement</th>
            <td>{{ $transaction->paymentMethod?->name ?? 'Selon échéancier convenu' }}</td>
        </tr>
        <tr>
            <th>Statut des règlements enregistrés</th>
            <td>
                @if($transaction->status === 'vendu')
                    <span style="color:#059669;font-weight:600;">Transaction finalisée (Vendu)</span>
                    @if($transaction->sold_at) le {{ $transaction->sold_at->format('d/m/Y') }}@endif
                @elseif($transaction->payment_completed_at)
                    <span style="color:#059669;font-weight:600;">Paiement intégral finalisé le {{ $transaction->payment_completed_at->format('d/m/Y') }}</span>
                @elseif($transaction->contract_signed_at)
                    <span style="color:#2563eb;font-weight:600;">Contrat signé le {{ $transaction->contract_signed_at->format('d/m/Y') }} — Règlement en cours</span>
                @else
                    <span style="color:#d97706;font-weight:600;">En cours d'instruction financière</span>
                    <br><span style="font-size:7.5pt;color:#64748b;">(Les montants indiqués ne constituent pas un reçu de paiement)</span>
                @endif
            </td>
        </tr>
    </table>

    {{-- Section: Modalités d'Acquisition --}}
    <h2 class="section-title">{{ $sec++ }}. Modalités d'Acquisition</h2>
    <table class="data-table">
        @if(!empty($purchase['purpose']))
            <tr>
                <th>Objectif de l'acquisition</th>
                <td>
                    @php
                        $purposes = [
                            'primary_residence' => 'Résidence principale',
                            'secondary_residence' => 'Résidence secondaire',
                            'rental_investment' => 'Investissement locatif',
                            'other' => $purchase['purpose_other'] ?? 'Autre',
                        ];
                    @endphp
                    {{ $purposes[$purchase['purpose']] ?? $purchase['purpose'] }}
                </td>
            </tr>
        @endif
        @if(!empty($purchase['timeline']))
            <tr>
                <th>Délai prévisionnel d'acquisition</th>
                <td>{{ $purchase['timeline'] }}</td>
            </tr>
        @endif
        <tr>
            <th>Calendrier des paiements & livraison</th>
            <td><span class="placeholder-text">À compléter / À confirmer par le promoteur lors de la signature définitive</span></td>
        </tr>
        <tr>
            <th>Conditions particulières / Notaire</th>
            <td><span class="placeholder-text">À désigner d'un commun accord entre les parties</span></td>
        </tr>
    </table>

    {{-- Disclaimer Box --}}
    <div class="disclaimer-box">
        <strong>AVERTISSEMENT LÉGAL ET VALEUR DU PRÉSENT DOCUMENT :</strong><br>
        Ce document est un <strong>projet préparatoire</strong> soumis à validation et à signature des parties. Il ne constitue pas un contrat signé, un acte authentique, une preuve de propriété ou un justificatif de paiement. Seul l'acte de vente notarié ou la convention sous seing privé définitive dument enregistrée confère des droits de propriété ou des engagements fermes.
    </div>

    {{-- Signatures --}}
    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-role">L'Acquéreur</div>
                <div class="sig-sub">Faire précéder de la mention manuscrite « Lu et approuvé, bon pour projet d'acquisition »</div>
                <div class="sig-line">Date et signature</div>
            </td>
            <td>
                <div class="sig-role">Pour la Société / Le Promoteur</div>
                <div class="sig-sub">
                    @if(!empty($companyRepresentative))
                        {{ $companyRepresentative }} (Représentant dument habilité)
                    @else
                        Représentant légal dument habilité
                    @endif
                </div>
                <div class="sig-line">Date, cachet et signature</div>
            </td>
        </tr>
        @if(!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name']))
            <tr>
                <td colspan="2" style="border-top:none;">
                    <div class="sig-role">Le Co-Acquéreur Déclaré</div>
                    <div class="sig-sub">Faire précéder de la mention manuscrite « Lu et approuvé »</div>
                    <div class="sig-line" style="margin-top:40px;">Date et signature</div>
                </td>
            </tr>
        @endif
    </table>

    {{-- ANNEXE : Illustrations 2D & 3D (Page finale dédiée divisée entre les deux visuels) --}}
    <div class="annexe-page">
        <div class="annexe-header">
            <span class="annexe-badge">ANNEXE CONTRACTUELLE</span>
            <div class="annexe-title">PLANS ET VISUALISATIONS DU BIEN IMMOBILIER</div>
            <div class="annexe-subtitle">Lot Réf. : <strong>{{ $property->reference }}</strong> · Projet : <strong>{{ $property->phase?->project?->label ?: $property->phase?->project?->name ?: 'Projet Immobilier' }}</strong></div>
        </div>

        <table class="annexe-split-table">
            <tr>
                <td class="annexe-half">
                    <div class="annexe-item-header">
                        <span class="annexe-item-badge">PLAN 2D</span>
                        <span class="annexe-item-title">Plan d'architecte coté — Réf. {{ $property->reference }}</span>
                    </div>
                    <div class="annexe-image-box">
                        @if(!empty($images['plan_2d']['available']) && !empty($images['plan_2d']['data_uri']))
                            <img src="{{ $images['plan_2d']['data_uri'] }}" class="annexe-img" alt="Plan 2D {{ $property->reference }}">
                        @else
                            <div class="annexe-placeholder">Plan 2D non disponible pour ce bien</div>
                        @endif
                    </div>
                </td>
            </tr>
            <tr>
                <td class="annexe-half">
                    <div class="annexe-item-header">
                        <span class="annexe-item-badge" style="background:#7c3aed;">RENDU 3D</span>
                        <span class="annexe-item-title">Visualisation 3D d'ambiance — Réf. {{ $property->reference }}</span>
                    </div>
                    <div class="annexe-image-box">
                        @if(!empty($images['vue_3d']['available']) && !empty($images['vue_3d']['data_uri']))
                            <img src="{{ $images['vue_3d']['data_uri'] }}" class="annexe-img" alt="Vue 3D {{ $property->reference }}">
                        @else
                            <div class="annexe-placeholder">Visualisation 3D non disponible pour ce bien</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <div class="annexe-note">
            Illustrations indicatives du bien {{ $property->reference }} annexées au projet {{ $transaction->reference }}. Les dimensions réelles et spécifications d'exécution des plans notariés prévalent.
        </div>
    </div>

</body>
</html>
