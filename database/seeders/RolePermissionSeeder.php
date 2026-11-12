<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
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
        Role::findOrCreate('Super Administrateur', 'web');
        Role::findOrCreate('Administrateur', 'web');
        Role::findOrCreate('Commercial', 'web');
        Role::findOrCreate('Comptable', 'web');
        Role::findOrCreate('Client', 'web');
    }
}
