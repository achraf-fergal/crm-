@extends('layouts.admin-pro')

@section('page-eyebrow','Administration')
@section('page-title','Gestion des permissions')

@section('content')

<style>

    .permissions-page{
        --emerald:#1F4739;
        --emerald-2:#2A5C4A;
        --porcelain:#F6F6F3;
        --card:#FFFFFF;
        --gold:#C9A227;
        --gold-light:#E4C766;
        --clay:#B5533C;
        --text:#1C2420;
        --text-muted:#6B756E;
        --line:#E4E4DE;
    }

    .permissions-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }

    .permissions-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }

    .permissions-page .btn-add-new{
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
    }

    .permissions-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

    .permissions-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }

    .permissions-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }

    .permissions-page .form-control,
    .permissions-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .permissions-page .form-control:focus,
    .permissions-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    .permissions-page .btn-filter{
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

    .permissions-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }

    .permissions-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }

    .permissions-page table{
        margin:0;
    }

    .permissions-page thead{
        background:var(--porcelain);
    }

    .permissions-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }

    .permissions-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }

    .permissions-page tbody tr:hover{
        background:var(--porcelain);
    }

    .permissions-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }

    .permissions-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }

    .permissions-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }

    .permissions-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }

    .permissions-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }

    .permissions-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }

    .permissions-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }

</style>

<div class="container-fluid permissions-page">

    <div class="toolbar">

        @can('permissions.create')

        <a href="{{ route('permissions.create') }}"
           class="btn-add-new">

            <i class="bi bi-plus-circle"></i>
            Ajouter une permission

        </a>

        @endcan

    </div>

    <div class="filters-card">

        <form method="GET"
              action="{{ route('permissions.index') }}"
              class="row g-3 align-items-end">

            <div class="col-md-10">
                <label>Recherche</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Rechercher une permission..."
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('permissions.index') }}" class="btn-filter flex-fill text-center">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>

        </form>

    </div>

    <div class="table-card">

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>

                        <th width="40">
                            <input type="checkbox" id="checkAll">
                        </th>

                        <th>ID</th>
                        <th>Nom</th>
                        <th>Guard</th>
                        <th class="text-center" width="150">Actions</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($permissions as $permission)

                    <tr>

                        <td>
                            <input
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $permission->id }}">
                        </td>

                        <td>{{ $permission->id }}</td>

                        <td>
                            <i class="bi bi-key-fill text-warning me-1"></i>
                            <strong>{{ $permission->name }}</strong>
                        </td>

                        <td>
                            <span class="badge bg-secondary">{{ $permission->guard_name }}</span>
                        </td>

                        <td class="text-center">

                            <div class="d-inline-flex gap-1">

                                @can('permissions.view')

                                <a href="{{ route('permissions.show',$permission->id) }}"
                                   class="btn btn-info btn-sm"
                                   title="Voir">

                                    <i class="bi bi-eye"></i>

                                </a>

                                @endcan

                                @can('permissions.edit')

                                <a href="{{ route('permissions.edit',$permission->id) }}"
                                   class="btn btn-warning btn-sm"
                                   title="Modifier">

                                    <i class="bi bi-pencil-square"></i>

                                </a>

                                @endcan

                                @can('permissions.delete')

                                <form action="{{ route('permissions.destroy',$permission->id) }}"
                                      method="POST"
                                      class="d-inline">

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Supprimer cette permission ?')"
                                        title="Supprimer">

                                        <i class="bi bi-trash"></i>

                                    </button>

                                </form>

                                @endcan

                            </div>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td colspan="5" class="text-center py-5" style="color:var(--text-muted);">

                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>

                            Aucune permission trouvée.

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    @if($permissions->hasPages())

    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">

        <div class="text-muted small">

            Affichage de

            <strong>{{ $permissions->firstItem() }}</strong>

            à

            <strong>{{ $permissions->lastItem() }}</strong>

            sur

            <strong>{{ $permissions->total() }}</strong>

            permissions

        </div>

        <div>

            {{ $permissions->links() }}

        </div>

    </div>

    @endif

</div>

<script>

document.getElementById('checkAll').addEventListener('change',function(){

    document.querySelectorAll('input[name="permissions[]"]').forEach(cb=>{

        cb.checked=this.checked;

    });

});

</script>

@endsection
