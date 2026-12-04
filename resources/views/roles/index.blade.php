@extends('layouts.admin-pro')
@section('page-eyebrow','Administration')
@section('page-title','Gestion des rôles')
@section('content')

<style>
    .roles-page{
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
    .roles-page .alert-success{
        background:#EAF3EC;
        border:1px solid #BFD9C6;
        color:var(--emerald);
        border-radius:10px;
    }
    .roles-page .toolbar{
        display:flex;
        justify-content:flex-end;
        align-items:center;
        flex-wrap:wrap;
        gap:12px;
        margin-bottom:18px;
    }
    .roles-page .btn-add-new{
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
    .roles-page .btn-add-new:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }
    .roles-page .filters-card{
        border:1px solid var(--line);
        border-radius:14px;
        background:var(--card);
        padding:18px 20px;
        margin-bottom:20px;
    }
    .roles-page .filters-card label{
        font-size:.75rem;
        font-weight:600;
        text-transform:uppercase;
        letter-spacing:.03em;
        color:var(--text-muted);
        margin-bottom:4px;
    }
    .roles-page .form-control,
    .roles-page .form-select{
        border:1px solid var(--line);
        border-radius:10px;
        padding:9px 12px;
        font-size:.88rem;
        background:var(--porcelain);
        color:var(--text);
    }
    .roles-page .form-control:focus,
    .roles-page .form-select:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }
    .roles-page .btn-filter{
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
    .roles-page .btn-filter:hover{
        border-color:var(--emerald);
        color:var(--emerald);
    }
    .roles-page .table-card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
        background:var(--card);
    }
    .roles-page table{
        margin:0;
    }
    .roles-page thead{
        background:var(--porcelain);
    }
    .roles-page thead th{
        color:var(--text-muted);
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        font-weight:700;
        border-bottom:1px solid var(--line);
        padding:14px 16px;
        white-space:nowrap;
    }
    .roles-page tbody td{
        padding:14px 16px;
        font-size:.88rem;
        color:var(--text);
        border-bottom:1px solid var(--line);
        vertical-align:middle;
    }
    .roles-page tbody tr:hover{
        background:var(--porcelain);
    }
    .roles-page .badge{
        font-size:.72rem;
        font-weight:600;
        border-radius:999px;
        padding:5px 11px;
    }
    .roles-page .btn-sm{
        border-radius:8px;
        border:none;
        font-size:.80rem;
        padding:6px 10px;
    }
    .roles-page .btn-info{
        background:var(--porcelain);
        color:var(--emerald);
        border:1px solid var(--line);
    }
    .roles-page .btn-warning{
        background:var(--gold);
        color:var(--emerald);
    }
    .roles-page .btn-danger{
        background:var(--clay);
        color:#fff;
    }
    .roles-page .page-link{
        color:var(--text);
        border-color:var(--line);
    }
    .roles-page .page-item.active .page-link{
        background:var(--gold);
        border-color:var(--gold);
        color:var(--emerald);
    }
</style>

<div class="container-fluid roles-page">

    <div class="toolbar">
        @can('roles.create')
            <a href="{{ route('roles.create') }}" class="btn-add-new">
                <i class="bi bi-plus-circle"></i>
                Ajouter un rôle
            </a>
        @endcan
    </div>

    <div class="filters-card">
        <form method="GET" action="{{ route('roles.index') }}" class="row g-3 align-items-end">
            <div class="col-md-10">
                <label>Recherche</label>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="Rechercher un rôle...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn-filter flex-fill">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('roles.index') }}" class="btn-filter flex-fill text-center">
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
                        <th>Permissions</th>
                        <th>Utilisateurs</th>
                        <th class="text-center" width="150">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td>
                                <input type="checkbox" name="roles[]" value="{{ $role->id }}">
                            </td>
                            <td>{{ $role->id }}</td>
                            <td>
                                <strong>{{ $role->name }}</strong>
                            </td>
                            <td>
                                @foreach($role->permissions->take(3) as $permission)
                                    <span class="badge bg-primary mb-1">{{ $permission->name }}</span>
                                @endforeach
                                @if($role->permissions->count() > 3)
                                    <button class="btn btn-sm btn-outline-secondary ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#permissions{{ $role->id }}">
                                        +{{ $role->permissions->count()-3 }}
                                    </button>
                                    <div class="collapse mt-2" id="permissions{{ $role->id }}">
                                        @foreach($role->permissions->slice(3) as $permission)
                                            <span class="badge bg-primary mb-1">{{ $permission->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-success">{{ $role->users->count() }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @can('roles.view')
                                        <a href="{{ route('roles.show', $role->id) }}" class="btn btn-info btn-sm" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('roles.edit')
                                        <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning btn-sm" title="Modifier">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endcan
                                    @can('delete', $role)
                                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Supprimer" onclick="return confirm('Supprimer ce rôle ?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucun rôle trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($roles->hasPages())
        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="text-muted small">
                Affichage de <strong>{{ $roles->firstItem() }}</strong> à <strong>{{ $roles->lastItem() }}</strong> sur <strong>{{ $roles->total() }}</strong> rôles
            </div>
            <div>
                {{ $roles->withQueryString()->links() }}
            </div>
        </div>
    @endif

</div>

<script>
    document.getElementById('checkAll').addEventListener('change', function(){
        document.querySelectorAll('input[name="roles[]"]').forEach(cb => {
            cb.checked = this.checked;
        });
    });
</script>

@endsection
