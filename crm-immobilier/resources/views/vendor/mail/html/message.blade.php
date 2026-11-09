<div class="mail">

<div class="header">

<img src="{{ asset('images/logo.png') }}" width="80">

<h1>CRM Immobilier</h1>

<p>Gestion & Transactions Immobilières</p>

</div>

<div class="content">

{!! Illuminate\Mail\Markdown::parse($slot) !!}

</div>

<div class="footer">

<strong>CRM Immobilier</strong>

</div>

</div>