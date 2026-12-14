<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['has_2d', 'has_3d'],
            fn (string $column): bool => Schema::hasColumn('properties', $column)
        ));

        if ($columns === []) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) use ($columns): void {
            foreach ($columns as $column) {
                $table->boolean($column)->nullable()->default(false)->change();
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['has_2d', 'has_3d'],
            fn (string $column): bool => Schema::hasColumn('properties', $column)
        ));

        if ($columns === []) {
            return;
        }

        foreach ($columns as $column) {
            if (DB::table('properties')->whereNull($column)->exists()) {
                throw new RuntimeException("Cannot rollback {$column}: NULL values exist. Resolve or export them first.");
            }
        }

        Schema::table('properties', function (Blueprint $table) use ($columns): void {
            foreach ($columns as $column) {
                $table->boolean($column)->nullable(false)->default(false)->change();
            }
        });
    }
};
