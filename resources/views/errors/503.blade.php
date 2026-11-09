<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance en cours — CRM Immobilier</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F8FAFC;
            font-family: 'Inter', sans-serif;
            color: #0F172A;
            padding: 24px;
        }
        .card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 48px;
            max-width: 520px;
            width: 100%;
            text-align: center;
            box-shadow: 0 10px 40px rgba(15, 23, 42, 0.08);
        }
        .icon {
            width: 72px;
            height: 72px;
            background: #FEF3C7;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
        }
        .icon svg {
            width: 36px;
            height: 36px;
            color: #B45309;
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 0 12px;
        }
        p {
            font-size: 1rem;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 24px;
        }
        .end-time {
            display: inline-block;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            border-radius: 999px;
            padding: 10px 20px;
            font-size: .9rem;
            color: #475569;
        }
        .actions {
            margin-top: 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            align-items: center;
        }
        .actions a, .actions button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: .9rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }
        .actions a.btn-primary {
            background: #0F172A;
            color: #FFFFFF;
            border: 1px solid #0F172A;
        }
        .actions button.btn-ghost, .actions a.btn-ghost {
            background: transparent;
            color: #475569;
            border: 1px solid #E2E8F0;
        }
        .actions form {
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </div>
        <h1>Maintenance en cours</h1>
        <p>{{ setting('maintenance_message', 'Le site est momentanément indisponible pour maintenance. Merci de revenir plus tard.') }}</p>

        @if(!empty(setting('maintenance_end_time')))
            <div class="end-time">
                Fin prévue : {{ setting('maintenance_end_time') }}
            </div>
        @endif

        <div class="footer">
            CRM Immobilier
        </div>

        <div class="actions">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost">Se déconnecter</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-primary">Connexion administrateur</a>
            @endauth
        </div>
    </div>
</body>
</html>
