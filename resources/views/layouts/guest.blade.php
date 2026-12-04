<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>CRM Immobilier</title>

    @vite(['resources/css/app.css','resources/js/app.js'])

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>

        body{

            background:#f5f7fb;

            font-family:'Segoe UI',sans-serif;

        }

        .card{

            border-radius:20px;

        }

        .input-group-text{

            background:white;

        }

        .form-control{

            height:48px;

        }

        .btn{

            height:48px;

            font-weight:600;

            border-radius:10px;

        }

    </style>

</head>

<body>

@yield('content')

</body>

</html>