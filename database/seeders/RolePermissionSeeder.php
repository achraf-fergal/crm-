<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Création des rôles.
     *
     * Les permissions sont gérées par la migration
     * 2026_08_18_110000_create_all_permissions_and_assign_roles.php
     * pour garantir la cohérence sur les environnements existants.
     */
    public function run(): void
    {
        $superAdmin = Role::findOrCreate('Super Administrateur', 'web');
        $admin = Role::findOrCreate('Administrateur', 'web');
        $commercial = Role::findOrCreate('Commercial', 'web');
        Role::findOrCreate('Comptable', 'web');
        Role::findOrCreate('Client', 'web');

        $apiPermissions = [
            'project-api-connections.view',
            'project-api-connections.create',
            'project-api-connections.edit',
            'project-api-connections.test',
            'project-api-connections.publish',
            'project-api-connections.pause',
            'project-api-connections.archive',
        ];

        foreach ($apiPermissions as $name) {
            $perm = Permission::findOrCreate($name, 'web');
            $superAdmin->givePermissionTo($perm);
            $admin->givePermissionTo($perm);
        }

        $manageAllPerm = Permission::findOrCreate('project-api-connections.manage-all', 'web');
        $superAdmin->givePermissionTo($manageAllPerm);
        $admin->givePermissionTo($manageAllPerm);
        $commercial->revokePermissionTo(array_merge($apiPermissions, [
            'project-api-connections.manage-all',
            'projects.create',
        ]));

        // These permissions are administrative, even if they were assigned manually before.
        $commercial->revokePermissionTo($manageAllPerm);
    }
}
