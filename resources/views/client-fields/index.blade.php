@extends('layouts.admin-pro')
@section('page-eyebrow', 'Clients')
@section('page-title', 'Champs personnalisés Clients')
@section('content')

<style>

    .client-fields-index-page{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --card:#FFFFFF;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --purple:#6f42c1;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .client-fields-index-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .client-fields-index-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .client-fields-index-page .btn-add-new{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        gap:8px;
        transition:all .2s;
    }

    .client-fields-index-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .client-fields-index-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .client-fields-index-page table{
        margin:0;
    }

    .client-fields-index-page thead{
        background:var(--porcelain);
    }

    .client-fields-index-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .client-fields-index-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .client-fields-index-page tbody tr:last-child td{
        border-bottom:none;
    }

    .client-fields-index-page tbody tr:hover{
        background:var(--porcelain);
    }

    .client-fields-index-page code{
        background:var(--porcelain);
        padding:3px 8px;
        border-radius:8px;
        color:var(--clay);
        font-size:.85rem;
    }

    .client-fields-index-page .text-primary{
        color:var(--emerald) !important;
    }

    .client-fields-index-page .badge{
        font-weight:600;
        font-size:.72rem;
        padding:5px 11px;
        border-radius:999px;
    }

    .client-fields-index-page .badge.bg-success{
        background:#2E4F3F !important;
        color:#fff !important;
    }

    .client-fields-index-page .badge.bg-warning{
        background:var(--gold) !important;
        color:var(--emerald) !important;
    }

    .client-fields-index-page .badge.bg-danger{
        background:#8C3F2C !important;
        color:#fff !important;
    }

    .client-fields-index-page .badge.bg-secondary{
        background:var(--porcelain) !important;
        color:var(--text-muted) !important;
        border:1px solid var(--line);
    }

    .client-fields-index-page .badge.bg-primary{
        background:var(--emerald) !important;
        color:#fff !important;
    }

    .client-fields-index-page .badge.bg-info{
        background:#E4EEE6 !important;
        color:var(--emerald) !important;
    }

    .client-fields-index-page .badge.bg-dark{
        background:#212529 !important;
        color:#fff !important;
    }

    .client-fields-index-page .badge.bg-purple{
        background:var(--purple) !important;
        color:#fff !important;
    }

    .client-fields-index-page .badge.bg-light{
        background:var(--porcelain) !important;
        color:var(--text) !important;
        border:1px solid var(--line);
    }

    .client-fields-index-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.8rem;
        padding:6px 10px;
        transition:all .15s;
    }

    .client-fields-index-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .client-fields-index-page .btn-info:hover{
        background:#fff;
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .client-fields-index-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .client-fields-index-page .btn-warning:hover{
        background:var(--gold-light);
        color:var(--emerald);
        transform:scale(1.05);
    }

    .client-fields-index-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .client-fields-index-page .btn-danger:hover{
        background:#8C3F2C;
        color:#fff;
        transform:scale(1.05);
    }

    .client-fields-index-page .empty-state{
        padding:60px 20px;
        text-align:center;
        color:var(--text-muted);
    }

    .client-fields-index-page .empty-state i{
        font-size:3rem;
        color:var(--line);
        margin-bottom:16px;
        display:block;
    }

    .client-fields-index-page .empty-state h5{
        color:var(--text);
        font-weight:600;
    }

    .client-fields-index-page .sort-handle{
        cursor:grab;
        color:var(--text-muted);
    }

    .client-fields-index-page .sort-handle:hover{
        color:var(--text);
    }

    .client-fields-index-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .client-fields-index-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .client-fields-index-page .form-control,
    .client-fields-index-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .client-fields-index-page .form-control:focus,
    .client-fields-index-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .client-fields-index-page .btn-filter{
        border:1px solid var(--line);
        border-radius:10px;
        color:var(--text-muted);
        font-size:.85rem;
        padding:9px 16px;
        background:#fff;
        font-weight:600;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
    }

    .client-fields-index-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .client-fields-index-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .client-fields-index-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid client-fields-index-page">

    <div class="toolbar">
        @can('client-fields.create')
            <a href="{{ route('client-fields.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Nouveau champ
            </a>
        @endcan
    </div>

    <div class="table-card">

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th style="width:40px"></th> <!-- Pour le drag & drop -->
                        <th>Nom</th>
                        <th>Slug</th>
                        <th>Type</th>
                        <th class="text-center">Obligatoire</th>
                        <th class="text-center">Statut</th>
                        <th class="text-center">Ordre</th>
                        <th width="140" class="text-center">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($clientFields as $field)
                        <tr>
                            <td>
                                <i class="bi bi-grip-vertical sort-handle"></i>
                            </td>

                            <td>
                                <span class="fw-semibold text-primary">
                                    {{ $field->name }}
                                </span>
                            </td>

                            <td>
                                <code>{{ $field->slug }}</code>
                            </td>

                            <td>
                                @switch($field->type)
                                    @case('text')
                                        <span class="badge bg-primary">Texte</span>
                                        @break
                                    @case('textarea')
                                        <span class="badge bg-info">Zone texte</span>
                                        @break
                                    @case('number')
                                        <span class="badge bg-warning">Nombre</span>
                                        @break
                                    @case('date')
                                        <span class="badge bg-secondary">Date</span>
                                        @break
                                    @case('email')
                                        <span class="badge bg-success">Email</span>
                                        @break
                                    @case('phone')
                                        <span class="badge bg-dark">Téléphone</span>
                                        @break
                                    @case('select')
                                        <span class="badge bg-purple">Liste</span>
                                        @break
                                    @case('checkbox')
                                        <span class="badge bg-danger">Checkbox</span>
                                        @break
                                    @default
                                        <span class="badge bg-light">{{ $field->type }}</span>
                                @endswitch
                            </td>

                            <td class="text-center">
                                @if($field->required)
                                    <span class="badge bg-success">Oui</span>
                                @else
                                    <span class="badge bg-secondary">Non</span>
                                @endif
                            </td>

                            <td class="text-center">
                                @if($field->status)
                                    <span class="badge bg-success">Actif</span>
                                @else
                                    <span class="badge bg-danger">Inactif</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <span class="badge bg-light">{{ $field->sort_order }}</span>
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('client-fields.view')
                                        <a href="{{ route('client-fields.show',$field) }}"
                                           class="btn btn-info btn-sm">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan

                                    @can('client-fields.edit')
                                        <a href="{{ route('client-fields.edit',$field) }}"
                                           class="btn btn-warning btn-sm">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan

                                    @can('client-fields.delete')
                                        <form action="{{ route('client-fields.destroy',$field) }}"
                                              method="POST"
                                              class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button onclick="return confirm('Supprimer ce champ ?')"
                                                    class="btn btn-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty-state">
                                <i class="bi bi-layout-text-window"></i>
                                <h5>Aucun champ personnalisé</h5>
                                <p class="text-muted">
                                    Commencez par créer votre premier champ personnalisé.
                                </p>
                                @can('client-fields.create')
                                    <a href="{{ route('client-fields.create') }}" 
                                       class="btn-add-new mt-3 d-inline-flex">
                                        <i class="bi bi-plus-circle"></i>
                                        Créer un champ
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>

        </div>

        @if($clientFields->total() > 20)
            <div class="pagination-wrapper p-3 border-top">
                {{ $clientFields->links() }}
            </div>
        @endif

    </div>

</div>

@endsection