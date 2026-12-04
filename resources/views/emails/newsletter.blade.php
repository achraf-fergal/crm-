<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $newsletter->subject }}</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body {
            margin: 0 !important;
            padding: 0 !important;
            background-color: #f5f5f3;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        .email-wrapper {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06);
        }
        .email-header {
            background-color: #1F4739;
            background: linear-gradient(135deg, #1F4739 0%, #2A5C4A 100%);
            padding: 40px 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            color: #ffffff;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .email-header .tagline {
            margin-top: 8px;
            color: #C9A227;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .email-body {
            padding: 40px 30px;
            color: #1C2420;
            font-size: 16px;
            line-height: 1.7;
        }
        .email-body p { margin: 0 0 16px 0; }
        .email-body h2, .email-body h3 {
            color: #1F4739;
            margin-top: 0;
            margin-bottom: 14px;
            font-weight: 700;
        }
        .email-body h2 { font-size: 22px; }
        .email-body h3 { font-size: 18px; }
        .email-body a {
            color: #1F4739;
            text-decoration: underline;
            font-weight: 600;
        }
        .email-body ul, .email-body ol {
            margin: 0 0 16px 0;
            padding-left: 24px;
        }
        .email-body li { margin-bottom: 6px; }
        .btn-primary {
            display: inline-block;
            background-color: #C9A227;
            color: #1F4739 !important;
            text-decoration: none !important;
            font-weight: 700;
            font-size: 15px;
            padding: 14px 32px;
            border-radius: 999px;
            margin: 20px 0;
        }
        .divider {
            border: none;
            border-top: 1px solid #E4E4DE;
            margin: 28px 0;
        }
        .signature {
            margin-top: 24px;
            font-style: italic;
            color: #6B756E;
        }
        .email-footer {
            background-color: #F6F6F3;
            padding: 28px 30px;
            text-align: center;
            font-size: 13px;
            color: #6B756E;
            line-height: 1.6;
        }
        .email-footer p { margin: 0 0 8px 0; }
        .email-footer .brand {
            color: #1F4739;
            font-weight: 700;
            font-size: 14px;
        }
        .email-footer .social-links {
            margin: 14px 0;
        }
        .email-footer .social-links a {
            display: inline-block;
            margin: 0 6px;
            color: #1F4739;
            text-decoration: none;
        }
        @media screen and (max-width: 600px) {
            .email-wrapper { width: 100% !important; border-radius: 0 !important; }
            .email-header, .email-body, .email-footer { padding-left: 20px !important; padding-right: 20px !important; }
            .email-header h1 { font-size: 22px !important; }
        }
    </style>
</head>
<body>
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color:#f5f5f3; padding: 30px 0;">
        <tr>
            <td align="center">
                <div class="email-wrapper">
                    <!-- Header -->
                    <div class="email-header">
                        <h1>{{ config('app.name', 'CRM Immobilier') }}</h1>
                        <div class="tagline">L'immobilier autrement</div>
                    </div>

                    <!-- Body -->
                    <div class="email-body">
                        <p>Bonjour {{ $client->full_name ?? 'Madame, Monsieur' }},</p>

                        {!! nl2br(e($newsletter->content)) !!}

                        <hr class="divider">

                        <p class="signature">
                            L'équipe {{ config('app.name', 'CRM Immobilier') }}
                        </p>
                    </div>

                    <!-- Footer -->
                    <div class="email-footer">
                        <p class="brand">{{ config('app.name', 'CRM Immobilier') }}</p>
                        <p>
                            Vous recevez cet email car vous êtes inscrit sur notre plateforme.<br>
                            &copy; {{ date('Y') }} {{ config('app.name', 'CRM Immobilier') }}. Tous droits réservés.
                        </p>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
