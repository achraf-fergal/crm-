<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $documentTitle }} - {{ $transaction->reference }}</title>
    <style>
        @page {
            margin: 25mm 20mm 25mm 20mm;
            size: a4 portrait;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            font-size: 10.5pt;
            line-height: 1.5;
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
            font-size: 44pt;
            font-weight: 900;
            color: rgba(220, 38, 38, 0.08);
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
            margin-bottom: 20px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
        }

        .header-table td {
            vertical-align: top;
            padding: 0;
        }

        .company-name {
            font-size: 16pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .company-meta {
            font-size: 8.5pt;
            color: #64748b;
            line-height: 1.4;
        }

        .doc-meta {
            text-align: right;
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.4;
        }

        .doc-badge {
            display: inline-block;
            background: #fef3c7;
            color: #b45309;
            font-weight: 700;
            font-size: 8pt;
            padding: 3px 8px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
            border: 1px solid #fde68a;
        }

        /* Document Title */
        .doc-title-container {
            text-align: center;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #b45309;
            padding: 12px 16px;
            margin-bottom: 22px;
            border-radius: 2px;
        }

        .doc-title {
            font-size: 14pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 9pt;
            color: #64748b;
            margin-top: 4px;
            font-style: italic;
        }

        /* Section Headings */
        h2.section-title {
            font-size: 11pt;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-top: 18px;
            margin-bottom: 10px;
        }

        /* Tables */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }

        table.data-table th,
        table.data-table td {
            padding: 6px 10px;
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

        /* Disclaimer Box */
        .disclaimer-box {
            background-color: #fffbeb;
            border: 1px solid #fef3c7;
            border-left: 3px solid #d97706;
            padding: 8px 12px;
            font-size: 8pt;
            color: #92400e;
            line-height: 1.45;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        /* Signatures block */
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .signatures-table td {
            width: 50%;
            vertical-align: top;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }

        .sig-role {
            font-weight: 700;
            font-size: 9pt;
            color: #0f172a;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .sig-sub {
            font-size: 8pt;
            color: #64748b;
            margin-bottom: 50px;
        }

        .sig-line {
            border-top: 1px dashed #94a3b8;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #94a3b8;
            text-align: center;
        }

        .footer {
            position: fixed;
            bottom: 0mm;
            left: 0;
            right: 0;
            height: 12mm;
            border-top: 1px solid #e2e8f0;
            font-size: 7.5pt;
            color: #94a3b8;
            padding-top: 4px;
            display: flex;
            justify-content: space-between;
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
                    @if($companyIce) · ICE : {{ $companyIce }}@endif
                </div>
            </td>
            <td class="doc-meta">
                <span class="doc-badge">Projet de contrat</span><br>
                <strong>Réf. Document :</strong> {{ $documentReference }}<br>
                <strong>Réf. Transaction :</strong> {{ $transaction->reference }}<br>
                <strong>Date d'émission :</strong> {{ $generatedAt->format('d/m/Y à H:i') }}
            </td>
        </tr>
    </table>

    {{-- Document Title --}}
    <div class="doc-title-container">
        <h1 class="doc-title">PROJET DE CONTRAT DE RÉSERVATION</h1>
        <div class="doc-subtitle">Document préparatoire préalable à la signature de la convention de réservation</div>
    </div>

    {{-- Section A: Identification du Candidat Acquéreur --}}
    <h2 class="section-title">1. Identification du Candidat Réservataire</h2>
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
            <td><strong>{{ $customer['first_name'] ?? $client->first_name }} {{ $customer['last_name'] ?? $client->last_name }}</strong></td>
        </tr>
        <tr>
            <th>Coordonnées de contact</th>
            <td>
                Email : {{ $customer['email'] ?? $client->email }}<br>
                Téléphone principal : {{ $customer['phone'] ?? $client->phone ?? '—' }}
                @if(!empty($customer['secondary_phone']))
                    <br>Téléphone secondaire : {{ $customer['secondary_phone'] }}
                @endif
            </td>
        </tr>
        <tr>
            <th>Adresse de résidence</th>
            <td>
                {{ $customer['address'] ?? $client->address ?? '—' }}<br>
                {{ $customer['city'] ?? $client->city ?? '—' }}@if(!empty($customer['country_of_residence'])) ({{ $customer['country_of_residence'] }})@endif
            </td>
        </tr>
    </table>

    {{-- Section B: Co-Acquéreur (le cas échéant) --}}
    @if(!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name']))
        <h2 class="section-title">2. Co-Acquéreur Déclaré</h2>
        <table class="data-table">
            <tr>
                <th>Nom et Prénom</th>
                <td><strong>{{ $coAcquirer['first_name'] ?? '' }} {{ $coAcquirer['last_name'] ?? '' }}</strong></td>
            </tr>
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
                        Consentement déclaré par le candidat réservataire principal le {{ isset($coAcquirer['declared_at']) ? \Carbon\Carbon::parse($coAcquirer['declared_at'])->format('d/m/Y') : '—' }}.
                        <br><span style="font-size:8pt;color:#64748b;">(À confirmer par signature directe du co-acquéreur)</span>
                    @else
                        Non spécifié
                    @endif
                </td>
            </tr>
        </table>
    @endif

    {{-- Section C: Désignation du Bien Immobilier --}}
    <h2 class="section-title">{{ (!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name'])) ? '3' : '2' }}. Désignation du Bien Réservé</h2>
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
            <th>Superficie habitable indicative</th>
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
    </table>

    {{-- Section D: Conditions Financières Commerciales --}}
    <h2 class="section-title">{{ (!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name'])) ? '4' : '3' }}. Conditions Financières Convenues</h2>
    <table class="data-table">
        <tr>
            <th>Prix de vente convenu (TTC)</th>
            <td><strong style="font-size:11pt;color:#0f172a;">{{ number_format((float)$transaction->sale_price, 2, ',', ' ') }} MAD</strong></td>
        </tr>
        <tr>
            <th>Montant de l'acompte de réservation convenu</th>
            <td>
                @if($transaction->reservation_amount)
                    <strong>{{ number_format((float)$transaction->reservation_amount, 2, ',', ' ') }} MAD</strong>
                @else
                    <span class="placeholder-text">À compléter / À confirmer par le promoteur</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Statut de l'acompte</th>
            <td>
                @if($transaction->payment_completed_at)
                    <span style="color:#059669;font-weight:600;">Encaissé le {{ $transaction->payment_completed_at->format('d/m/Y') }}</span>
                @else
                    <span style="color:#d97706;font-weight:600;">En attente de versement / règlement</span>
                    <br><span style="font-size:8pt;color:#64748b;">(La seule mention du montant ne vaut pas preuve de paiement)</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Mode de paiement prévu</th>
            <td>{{ $transaction->paymentMethod?->name ?? ($financing['mode'] ?? 'À convenir avec le promoteur') }}</td>
        </tr>
        @if(!empty($financing['estimated_budget']))
            <tr>
                <th>Budget estimé déclaré par le client</th>
                <td>{{ number_format((float)$financing['estimated_budget'], 2, ',', ' ') }} MAD <span style="font-size:8pt;color:#64748b;">(Estimation déclarative)</span></td>
            </tr>
        @endif
    </table>

    {{-- Section E: Conditions et Délais de Réservation --}}
    <h2 class="section-title">{{ (!empty($coAcquirer['first_name']) || !empty($coAcquirer['last_name'])) ? '5' : '4' }}. Modalités de Réservation</h2>
    <table class="data-table">
        <tr>
            <th>Délai souhaité</th>
            <td>{{ $reservation['timeline'] ?? 'Selon convention' }}</td>
        </tr>
        <tr>
            <th>Date d'effet souhaitée</th>
            <td>{{ !empty($reservation['desired_date']) ? \Carbon\Carbon::parse($reservation['desired_date'])->format('d/m/Y') : 'À la date de signature de la convention' }}</td>
        </tr>
        <tr>
            <th>Conditions suspensives</th>
            <td><span class="placeholder-text">À compléter / À confirmer par le promoteur</span></td>
        </tr>
        <tr>
            <th>Délai de validité de la réservation</th>
            <td><span class="placeholder-text">30 jours à compter de l'encaissement de l'acompte (sauf stipulation expresse contraire)</span></td>
        </tr>
    </table>

    {{-- Disclaimer Box --}}
    <div class="disclaimer-box">
        <strong>AVERTISSEMENT LÉGAL ET VALEUR DU PRÉSENT DOCUMENT :</strong><br>
        Ce document est un <strong>projet préparatoire</strong> soumis à validation et à signature des parties. Il ne constitue pas un contrat signé, un acte authentique, une preuve de propriété ou un justificatif de paiement. Seule la convention de réservation définitive dument paraphée, signée et accompagnée de l'encaissement effectif de l'acompte engage les parties.
    </div>

    {{-- Signatures --}}
    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-role">Le Candidat Réservataire</div>
                <div class="sig-sub">Faire précéder de la mention manuscrite « Lu et approuvé, bon pour projet de réservation »</div>
                <div class="sig-line">Date et signature</div>
            </td>
            <td>
                <div class="sig-role">Pour la Société / Le Promoteur</div>
                <div class="sig-sub">Représentant légal dument habilité</div>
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

</body>
</html>
