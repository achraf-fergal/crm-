<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_api_connections', function (Blueprint $table): void {
            if (! Schema::hasColumn('project_api_connections', 'external_project_reference')) {
                $table->string('external_project_reference', 100)->nullable()->after('name');
            }
            if (! Schema::hasColumn('project_api_connections', 'sample_apartment_reference')) {
                $table->string('sample_apartment_reference', 100)->nullable()->after('external_project_reference');
            }
        });

        $propertyIndexes = collect(Schema::getIndexes('properties'))->pluck('name')->map('strtolower')->toArray();

        if (in_array('properties_maquette_reference_unique', $propertyIndexes, true)) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->dropUnique('properties_maquette_reference_unique');
            });
        }

        if (! in_array('properties_api_connection_reference_unique', $propertyIndexes, true) && ! in_array('properties_connection_maquette_ref_unique', $propertyIndexes, true)) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->unique(['maquette_api_connection_id', 'maquette_reference'], 'properties_api_connection_reference_unique');
            });
        }

        // Manage-all permission for Central Admin
        $permission = Permission::firstOrCreate([
            'name' => 'project-api-connections.manage-all',
            'guard_name' => 'web',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['Administrateur', 'Super Administrateur'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role && ! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('project_api_connections', function (Blueprint $table): void {
            if (Schema::hasColumn('project_api_connections', 'sample_apartment_reference')) {
                $table->dropColumn('sample_apartment_reference');
            }
            if (Schema::hasColumn('project_api_connections', 'external_project_reference')) {
                $table->dropColumn('external_project_reference');
            }
        });

        $propertyIndexes = collect(Schema::getIndexes('properties'))->pluck('name')->map('strtolower')->toArray();

        if (in_array('properties_api_connection_reference_unique', $propertyIndexes, true)) {
            Schema::table('properties', function (Blueprint $table): void {
                $table->dropUnique('properties_api_connection_reference_unique');
            });
        }

        $perm = Permission::where('name', 'project-api-connections.manage-all')->first();
        if ($perm) {
            $perm->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
