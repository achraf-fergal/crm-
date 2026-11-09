@extends('layouts.admin-pro')
@section('page-eyebrow', 'Marketing')
@section('page-title', 'Prévisualisation newsletter')
@section('content')

<style>
    .newsletter-preview-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .newsletter-preview-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .newsletter-preview-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .newsletter-preview-page .preview-frame{
        background:var(--card); border:1px solid var(--line); border-radius:14px;
        overflow:hidden; min-height:500px;
    }
    .newsletter-preview-page .preview-header{
        background:var(--porcelain); border-bottom:1px solid var(--line);
        padding:14px 20px; font-weight:600; color:var(--emerald);
    }
    .newsletter-preview-page .preview-body{
        padding:0;
    }
    .newsletter-preview-page iframe{
        width:100%; border:none; min-height:500px;
    }
</style>

<div class="container-fluid newsletter-preview-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('newsletters.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
        <div>
            <span class="badge bg-secondary">Objet : {{ $newsletter->subject }}</span>
        </div>
    </div>

    <div class="preview-frame">
        <div class="preview-header">
            <i class="bi bi-envelope"></i> Prévisualisation : {{ $newsletter->name }}
        </div>
        <div class="preview-body">
            <iframe srcdoc="{!! htmlspecialchars(view('emails.newsletter', ['newsletter' => $newsletter, 'client' => \App\Models\Client::first() ?? new \App\Models\Client(['first_name' => 'Prénom', 'last_name' => 'Nom'])])->render(), ENT_QUOTES, 'UTF-8') !!}"></iframe>
        </div>
    </div>

</div>

@endsection
