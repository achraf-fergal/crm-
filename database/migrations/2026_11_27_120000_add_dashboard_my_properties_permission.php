<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION_NAME = 'dashboard.my-properties.view';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => self::PERMISSION_NAME,
            'guard_name' => 'web',
        ]);

        // Preserve existing access for the Client role; administrators can
        // assign or revoke this permission independently for any role via /roles.
        $clientRole = Role::firstOrCreate([
            'name' => 'Client',
            'guard_name' => 'web',
        ]);

        if (! $clientRole->hasPermissionTo($permission)) {
            $clientRole->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::where('name', self::PERMISSION_NAME)
            ->where('guard_name', 'web')
            ->first();

        if ($permission) {
            foreach (Role::where('guard_name', 'web')->get() as $role) {
                if ($role->hasPermissionTo($permission)) {
                    $role->revokePermissionTo($permission);
                }
            }

            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
