<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const REVOKE_FROM_COMMERCIAL = [
        'projects.create',
        'projects.edit',
        'project-api-connections.view',
        'project-api-connections.create',
        'project-api-connections.edit',
        'project-api-connections.test',
        'project-api-connections.publish',
        'project-api-connections.pause',
        'project-api-connections.archive',
        'project-api-connections.manage-all',
    ];

    private const ADMIN_PERMISSIONS = [
        'projects.view',
        'projects.create',
        'projects.edit',
        'projects.delete',
        'project-api-connections.view',
        'project-api-connections.create',
        'project-api-connections.edit',
        'project-api-connections.test',
        'project-api-connections.publish',
        'project-api-connections.pause',
        'project-api-connections.archive',
        'project-api-connections.manage-all',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Assurer que toutes les permissions existent
        foreach (self::ADMIN_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Assurer que les admins ont toutes les permissions
        $adminPermissions = Permission::where('guard_name', 'web')
            ->whereIn('name', self::ADMIN_PERMISSIONS)
            ->get();

        foreach (['Super Administrateur', 'Administrateur'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($adminPermissions);
            }
        }

        // Révoquer les permissions par défaut du rôle Commercial
        $commercial = Role::where('name', 'Commercial')->where('guard_name', 'web')->first();
        if ($commercial) {
            foreach (self::REVOKE_FROM_COMMERCIAL as $permName) {
                if ($commercial->hasPermissionTo($permName)) {
                    $commercial->revokePermissionTo($permName);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $commercial = Role::where('name', 'Commercial')->where('guard_name', 'web')->first();
        if ($commercial) {
            $permissions = Permission::where('guard_name', 'web')
                ->whereIn('name', [
                    'projects.create',
                    'projects.edit',
                    'project-api-connections.view',
                    'project-api-connections.create',
                    'project-api-connections.edit',
                    'project-api-connections.test',
                    'project-api-connections.publish',
                    'project-api-connections.pause',
                    'project-api-connections.archive',
                ])
                ->get();
            $commercial->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
