@extends('layouts.admin-pro')
@section('page-eyebrow', 'Administration')
@section('page-title', 'Modifier un rôle')
@section('content')

<style>

    /* Reprend la palette du layout (emerald / gold) pour cette page */
    .role-form-page{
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

    .role-form-page .btn-back{
        display:inline-flex;
        align-items:center;
        gap:6px;
        color:var(--text-muted);
        font-size:.85rem;
        font-weight:600;
        text-decoration:none;
        padding:6px 2px;
        border-bottom:1px solid transparent;
    }

    .role-form-page .btn-back i{
        font-size:1rem;
    }

    .role-form-page .btn-back:hover{
        color:var(--emerald);
        border-bottom-color:var(--gold);
    }

    .role-form-page .card{
        border:1px solid var(--line);
        border-radius:14px;
        border-left:3px solid var(--gold);
        overflow:hidden;
    }

    .role-form-page .card-body{
        padding:28px;
    }

    .role-form-page label.form-label{
        font-size:.82rem;
        font-weight:600;
        color:var(--text-muted);
        text-transform:uppercase;
        letter-spacing:.03em;
    }

    .role-form-page .form-control{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        font-size:.9rem;
        background:var(--porcelain);
        color:var(--text);
    }

    .role-form-page .form-control:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
        background:#fff;
    }

    /* ---- Permissions ---- */

    .role-form-page .category-card{
        border:1px solid var(--line);
        border-radius:12px;
        background:#fff;
        margin-bottom:20px;
        overflow:hidden;
    }

    .role-form-page .category-header{
        background:var(--porcelain);
        padding:12px 18px;
        border-bottom:1px solid var(--line);
        display:flex;
        align-items:center;
        justify-content:space-between;
    }

    .role-form-page .category-title{
        font-size:.9rem;
        font-weight:700;
        color:var(--emerald);
        display:flex;
        align-items:center;
        gap:8px;
        margin:0;
    }

    .role-form-page .category-actions{
        display:flex;
        gap:8px;
    }

    .role-form-page .btn-toggle-cat{
        font-size:.75rem;
        font-weight:600;
        padding:2px 8px;
        border-radius:6px;
        border:1px solid var(--line);
        background:#fff;
        color:var(--text-muted);
        cursor:pointer;
        transition:all .15s ease;
    }

    .role-form-page .btn-toggle-cat:hover{
        border-color:var(--gold);
        color:var(--emerald);
    }

    .role-form-page .category-body{
        padding:16px;
    }

    .role-form-page .permission-box{
        border:1px solid var(--line);
        border-radius:10px;
        padding:10px 14px;
        background:var(--porcelain);
        height:100%;
        transition:border-color .15s ease, background .15s ease;
    }

    .role-form-page .permission-box:hover{
        border-color:var(--gold-light);
    }

    .role-form-page .permission-box.disabled-box{
        opacity:.65;
        background:#f0f0f0;
        border-style:dashed;
    }

    .role-form-page .form-check-input{
        border:1px solid var(--line);
    }

    .role-form-page .form-check-input:checked{
        background-color:var(--emerald);
        border-color:var(--emerald);
    }

    .role-form-page .form-check-input:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(201,162,39,.15);
    }

    .role-form-page .form-check-label{
        font-size:.87rem;
        color:var(--text);
    }

    /* ---- Boutons ---- */

    .role-form-page .btn-save{
        background:var(--gold);
        border:none;
        color:var(--emerald);
        font-weight:700;
        border-radius:999px;
        padding:10px 22px;
        font-size:.88rem;
    }

    .role-form-page .btn-save:hover{
        background:var(--gold-light);
        color:var(--emerald);
    }

</style>

<div class="container-fluid role-form-page">

    <div class="mb-3">
        <a href="{{ route('roles.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Retour à la liste
        </a>
    </div>

    <div class="card">

        <div class="card-body">

            <form action="{{ route('roles.update',$role->id) }}"
                  method="POST">

                @csrf
                @method('PUT')

                <div class="mb-3">

                    <label class="form-label">

                        Nom du rôle

                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="{{ old('name',$role->name) }}">

                </div>

                <div class="mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label class="form-label mb-0" style="font-size:.95rem;">
                            Permissions attribuées
                        </label>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.role-form-page input[type=checkbox]:not(:disabled)').forEach(c => c.checked = true)">
                                <i class="bi bi-check-all"></i> Tout cocher
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.role-form-page input[type=checkbox]:not(:disabled)').forEach(c => c.checked = false)">
                                <i class="bi bi-x"></i> Tout décocher
                            </button>
                        </div>
                    </div>

                    @php
                        $roleIsAdmin = in_array($role->name, ['Super Administrateur', 'Administrateur']);

                        $permissionLabels = [
                            // Projets
                            'projects.view' => 'Consulter les projets',
                            'projects.create' => 'Créer des projets',
                            'projects.edit' => 'Modifier les projets',
                            'projects.delete' => 'Supprimer les projets',
                            'project-images.view' => 'Voir les images des projets',
                            'project-images.create' => 'Ajouter des images aux projets',
                            'project-images.delete' => 'Supprimer des images de projets',

                            // Connexions API Maquette
                            'project-api-connections.view' => 'Consulter les connexions API Maquette',
                            'project-api-connections.create' => 'Créer des connexions API Maquette',
                            'project-api-connections.edit' => 'Modifier les connexions API Maquette',
                            'project-api-connections.test' => 'Tester la connexion API Maquette',
                            'project-api-connections.publish' => 'Publier une connexion API Maquette',
                            'project-api-connections.pause' => 'Suspendre une connexion API Maquette',
                            'project-api-connections.archive' => 'Archiver / Supprimer une connexion',
                            'project-api-connections.manage-all' => 'Administration globale (Tous projets)',

                            // Phases
                            'phases.view' => 'Consulter les phases',
                            'phases.create' => 'Créer des phases',
                            'phases.edit' => 'Modifier les phases',
                            'phases.delete' => 'Supprimer les phases',

                            // Biens & Propriétés
                            'properties.view' => 'Consulter les biens',
                            'properties.create' => 'Créer des biens',
                            'properties.edit' => 'Modifier les biens',
                            'properties.delete' => 'Supprimer les biens',
                            'property-images.view' => 'Voir les images des biens',
                            'property-images.create' => 'Ajouter des images aux biens',
                            'property-images.delete' => 'Supprimer des images de biens',
                            'property-types.view' => 'Consulter les types de biens',
                            'property-types.create' => 'Créer des types de biens',
                            'property-types.edit' => 'Modifier les types de biens',
                            'property-types.delete' => 'Supprimer les types de biens',
                            'property-statuses.view' => 'Consulter les statuts de biens',
                            'property-statuses.create' => 'Créer des statuts de biens',
                            'property-statuses.edit' => 'Modifier les statuts de biens',
                            'property-statuses.delete' => 'Supprimer les statuts de biens',

                            // Clients
                            'clients.view' => 'Consulter les clients',
                            'clients.create' => 'Créer des clients',
                            'clients.edit' => 'Modifier les clients',
                            'clients.delete' => 'Supprimer les clients',
                            'client-sources.view' => 'Consulter les sources clients',
                            'client-sources.create' => 'Créer des sources clients',
                            'client-sources.edit' => 'Modifier les sources clients',
                            'client-sources.delete' => 'Supprimer les sources clients',
                            'client-fields.view' => 'Consulter les champs personnalisés',
                            'client-fields.create' => 'Créer des champs personnalisés',
                            'client-fields.edit' => 'Modifier les champs personnalisés',
                            'client-fields.delete' => 'Supprimer les champs personnalisés',

                            // Transactions
                            'transactions.view' => 'Consulter les transactions',
                            'transactions.create' => 'Créer des transactions',
                            'transactions.edit' => 'Modifier les transactions',
                            'transactions.delete' => 'Supprimer les transactions',

                            // Rendez-vous & Visites
                            'appointments.view' => 'Consulter les rendez-vous',
                            'appointments.create' => 'Créer des rendez-vous',
                            'appointments.edit' => 'Modifier les rendez-vous',
                            'appointments.delete' => 'Supprimer les rendez-vous',
                            'visit_reports.view' => 'Consulter les rapports de visite',
                            'visit_reports.create' => 'Créer des rapports de visite',
                            'visit_reports.edit' => 'Modifier les rapports de visite',
                            'visit_reports.delete' => 'Supprimer les rapports de visite',

                            // Documents
                            'documents.view' => 'Consulter les documents',
                            'documents.create' => 'Créer des documents',
                            'documents.delete' => 'Supprimer les documents',
                            'document-categories.view' => 'Consulter les catégories de documents',
                            'document-categories.create' => 'Créer des catégories de documents',
                            'document-categories.edit' => 'Modifier les catégories de documents',
                            'document-categories.delete' => 'Supprimer les catégories de documents',

                            // Tâches & Campagnes
                            'tasks.view' => 'Consulter les tâches',
                            'tasks.create' => 'Créer des tâches',
                            'tasks.edit' => 'Modifier les tâches',
                            'tasks.delete' => 'Supprimer les tâches',
                            'campaigns.view' => 'Consulter les campagnes marketing',
                            'campaigns.create' => 'Créer des campagnes marketing',
                            'campaigns.edit' => 'Modifier les campagnes marketing',
                            'campaigns.delete' => 'Supprimer les campagnes marketing',
                            'campaigns.toggle' => 'Activer/Désactiver les campagnes',

                            // Utilisateurs & Rôles
                            'users.view' => 'Consulter les utilisateurs',
                            'users.create' => 'Créer des utilisateurs',
                            'users.edit' => 'Modifier les utilisateurs',
                            'users.delete' => 'Supprimer les utilisateurs',
                            'roles.view' => 'Consulter les rôles',
                            'roles.create' => 'Créer des rôles',
                            'roles.edit' => 'Modifier les rôles',
                            'roles.delete' => 'Supprimer les rôles',

                            // Système & Administration
                            'settings.view' => 'Consulter les paramètres',
                            'settings.edit' => 'Modifier les paramètres',
                            'reporting.view' => 'Consulter les rapports',
                            'reporting.export' => 'Exporter les rapports',
                            'audit-logs.view' => 'Consulter les journaux d\'audit',
                            'backups.view' => 'Consulter les sauvegardes',
                            'backups.create' => 'Créer des sauvegardes',
                            'backups.download' => 'Télécharger des sauvegardes',
                            'backups.delete' => 'Supprimer des sauvegardes',
                            'dashboard-widgets.view' => 'Consulter les widgets',
                            'dashboard-widgets.create' => 'Créer des widgets',
                            'dashboard-widgets.edit' => 'Modifier les widgets',
                            'dashboard-widgets.delete' => 'Supprimer les widgets',
                            'dashboard-widgets.toggle' => 'Activer/Désactiver les widgets',

                            // Espace personnel & Portail client
                            'dashboard.my-properties.view' => 'Accéder à Mes biens',
                        ];

                        $categories = [
                            'projets' => [
                                'title' => 'Gestion des Projets',
                                'icon' => 'bi-folder',
                                'badge' => $role->name === 'Commercial' ? 'Limité aux projets assignés' : null,
                                'description' => $role->name === 'Commercial' ? 'L\'accès du commercial est toujours restreint aux projets auxquels il est explicitement affecté.' : null,
                                'permissions' => ['projects.view', 'projects.create', 'projects.edit', 'projects.delete', 'project-images.view', 'project-images.create', 'project-images.delete'],
                            ],
                            'maquette' => [
                                'title' => 'Connexions API Maquette',
                                'icon' => 'bi-diagram-3',
                                'badge' => $role->name === 'Commercial' ? 'Projets assignés uniquement' : null,
                                'description' => 'Configuration des liaisons avec Maquette 3D pour la synchronisation des appartements et des statuts.',
                                'permissions' => [
                                    'project-api-connections.view',
                                    'project-api-connections.create',
                                    'project-api-connections.edit',
                                    'project-api-connections.test',
                                    'project-api-connections.publish',
                                    'project-api-connections.pause',
                                    'project-api-connections.archive',
                                    'project-api-connections.manage-all',
                                ],
                            ],
                            'phases' => [
                                'title' => 'Phases de Projets',
                                'icon' => 'bi-layers',
                                'permissions' => ['phases.view', 'phases.create', 'phases.edit', 'phases.delete'],
                            ],
                            'biens' => [
                                'title' => 'Biens Immobiliers & Typologies',
                                'icon' => 'bi-houses',
                                'permissions' => [
                                    'properties.view', 'properties.create', 'properties.edit', 'properties.delete',
                                    'property-types.view', 'property-types.create', 'property-types.edit', 'property-types.delete',
                                    'property-statuses.view', 'property-statuses.create', 'property-statuses.edit', 'property-statuses.delete',
                                    'property-images.view', 'property-images.create', 'property-images.delete',
                                ],
                            ],
                            'clients' => [
                                'title' => 'Gestion des Clients',
                                'icon' => 'bi-people',
                                'permissions' => [
                                    'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
                                    'client-sources.view', 'client-sources.create', 'client-sources.edit', 'client-sources.delete',
                                    'client-fields.view', 'client-fields.create', 'client-fields.edit', 'client-fields.delete',
                                ],
                            ],
                            'transactions' => [
                                'title' => 'Transactions Immobilières',
                                'icon' => 'bi-currency-exchange',
                                'permissions' => ['transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete'],
                            ],
                            'visites' => [
                                'title' => 'Rendez-vous & Rapports de Visite',
                                'icon' => 'bi-calendar-check',
                                'permissions' => [
                                    'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.delete',
                                    'visit_reports.view', 'visit_reports.create', 'visit_reports.edit', 'visit_reports.delete',
                                ],
                            ],
                            'documents' => [
                                'title' => 'Documents & GED',
                                'icon' => 'bi-file-earmark-text',
                                'permissions' => [
                                    'documents.view', 'documents.create', 'documents.delete',
                                    'document-categories.view', 'document-categories.create', 'document-categories.edit', 'document-categories.delete',
                                ],
                            ],
                            'taches' => [
                                'title' => 'Tâches & Marketing',
                                'icon' => 'bi-check2-square',
                                'permissions' => [
                                    'tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete',
                                    'campaigns.view', 'campaigns.create', 'campaigns.edit', 'campaigns.delete', 'campaigns.toggle',
                                ],
                            ],
                            'utilisateurs' => [
                                'title' => 'Utilisateurs & Rôles',
                                'icon' => 'bi-shield-lock',
                                'permissions' => [
                                    'users.view', 'users.create', 'users.edit', 'users.delete',
                                    'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
                                ],
                            ],
                            'systeme' => [
                                'title' => 'Système, Audit & Paramètres',
                                'icon' => 'bi-gear',
                                'permissions' => [
                                    'settings.view', 'settings.edit',
                                    'reporting.view', 'reporting.export',
                                    'audit-logs.view',
                                    'backups.view', 'backups.create', 'backups.download', 'backups.delete',
                                    'dashboard-widgets.view', 'dashboard-widgets.create', 'dashboard-widgets.edit', 'dashboard-widgets.delete', 'dashboard-widgets.toggle',
                                ],
                            ],
                            'espace_personnel' => [
                                'title' => 'Espace personnel & Portail client',
                                'icon' => 'bi-house-heart',
                                'permissions' => [
                                    'dashboard.my-properties.view',
                                ],
                            ],
                        ];

                        $allPermModels = $permissions->keyBy('name');
                        $assignedNames = [];
                        foreach ($categories as $catData) {
                            $assignedNames = array_merge($assignedNames, $catData['permissions']);
                        }
                        $otherPerms = $permissions->whereNotIn('name', $assignedNames);
                    @endphp

                    @foreach($categories as $catKey => $category)
                        @php
                            $categoryPerms = collect($category['permissions'])
                                ->map(fn($pName) => $allPermModels->get($pName))
                                ->filter();
                        @endphp

                        @if($categoryPerms->isNotEmpty())
                            <div class="category-card">
                                <div class="category-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <h6 class="category-title">
                                            <i class="bi {{ $category['icon'] }}"></i>
                                            {{ $category['title'] }}
                                        </h6>
                                        @if(!empty($category['badge']))
                                            <span class="badge bg-secondary-subtle text-secondary border" style="font-size:0.72rem;">{{ $category['badge'] }}</span>
                                        @endif
                                    </div>
                                    <div class="category-actions">
                                        <button type="button" class="btn-toggle-cat" onclick="selectAllInCard(this, true)">Tout cocher</button>
                                        <button type="button" class="btn-toggle-cat" onclick="selectAllInCard(this, false)">Tout décocher</button>
                                    </div>
                                </div>
                                <div class="category-body">
                                    @if(!empty($category['description']))
                                        <div class="alert alert-light border py-2 px-3 mb-3 small text-muted">
                                            <i class="bi bi-info-circle me-1 text-primary"></i> {{ $category['description'] }}
                                        </div>
                                    @endif
                                    <div class="row">
                                        @foreach($categoryPerms as $permission)
                                            @php
                                                $isManageAll = ($permission->name === 'project-api-connections.manage-all');
                                                $isDisabled = $isManageAll && ! $roleIsAdmin;
                                                $isChecked = $role->hasPermissionTo($permission->name);
                                            @endphp
                                            <div class="col-md-6 col-lg-4 mb-2">
                                                <div class="permission-box {{ $isDisabled ? 'disabled-box' : '' }}">
                                                    <div class="form-check">
                                                        <input
                                                            class="form-check-input"
                                                            type="checkbox"
                                                            name="permissions[]"
                                                            value="{{ $permission->name }}"
                                                            id="permission{{ $permission->id }}"
                                                            {{ $isChecked && ! $isDisabled ? 'checked' : '' }}
                                                            {{ $isDisabled ? 'disabled' : '' }}>

                                                        <label class="form-check-label w-100" for="permission{{ $permission->id }}">
                                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                                <span class="fw-medium">{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                                                                @if($isManageAll)
                                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.65rem;">Admin</span>
                                                                @endif
                                                            </div>
                                                            <div class="small text-muted font-monospace" style="font-size:0.75rem;">
                                                                {{ $permission->name }}
                                                            </div>
                                                            @if($isDisabled)
                                                                <div class="text-danger small mt-1" style="font-size:0.72rem;">
                                                                    <i class="bi bi-lock-fill"></i> Non attribuable à ce rôle
                                                                </div>
                                                            @endif
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    @if($otherPerms->isNotEmpty())
                        <div class="category-card">
                            <div class="category-header">
                                <h6 class="category-title">
                                    <i class="bi bi-three-dots"></i> Autres Permissions
                                </h6>
                                <div class="category-actions">
                                    <button type="button" class="btn-toggle-cat" onclick="selectAllInCard(this, true)">Tout cocher</button>
                                    <button type="button" class="btn-toggle-cat" onclick="selectAllInCard(this, false)">Tout décocher</button>
                                </div>
                            </div>
                            <div class="category-body">
                                <div class="row">
                                    @foreach($otherPerms as $permission)
                                        <div class="col-md-6 col-lg-4 mb-2">
                                            <div class="permission-box">
                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        name="permissions[]"
                                                        value="{{ $permission->name }}"
                                                        id="permission{{ $permission->id }}"
                                                        {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>

                                                    <label class="form-check-label w-100" for="permission{{ $permission->id }}">
                                                        <span class="fw-medium">{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                                                        <div class="small text-muted font-monospace" style="font-size:0.75rem;">{{ $permission->name }}</div>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                </div>

                <div class="text-end">

                    <button class="btn btn-save">

                        <i class="bi bi-check-circle"></i>
                        Mettre à jour

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
function selectAllInCard(btn, check) {
    const card = btn.closest('.category-card');
    if (!card) return;
    card.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(cb => {
        cb.checked = check;
    });
}
</script>

@endsection