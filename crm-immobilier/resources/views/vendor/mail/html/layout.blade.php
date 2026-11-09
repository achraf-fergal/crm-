<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>{{ config('app.name') }}</title>

{!! $head ?? '' !!}

</head>

<body style="margin:0;background:#F6F6F3;">

<table width="100%" cellpadding="0" cellspacing="0">

{!! $header ?? '' !!}

<tr>

<td align="center">

{!! $slot !!}

</td>

</tr>

{!! $footer ?? '' !!}

</table>

</body>

</html>