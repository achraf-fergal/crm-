<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'projects.create', 'projects.edit',
        'phases.create', 'phases.edit', 'phases.delete',
        'properties.create', 'properties.edit', 'properties.delete',
        'project-images.delete', 'property-images.delete',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::where('guard_name', 'web')->whereIn('name', self::PERMISSIONS)->get());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::where('name', 'Commercial')->where('guard_name', 'web')->first();
        if ($role) {
            $role->revokePermissionTo(self::PERMISSIONS);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
