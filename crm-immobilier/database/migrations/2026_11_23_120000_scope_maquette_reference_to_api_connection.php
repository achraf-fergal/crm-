<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropUnique('properties_maquette_reference_unique');
            $table->unique(
                ['maquette_api_connection_id', 'maquette_reference'],
                'properties_api_connection_reference_unique'
            );
        });
    }

    public function down(): void
    {
        $hasDuplicates = DB::table('properties')
            ->select('maquette_reference')
            ->whereNotNull('maquette_reference')
            ->groupBy('maquette_reference')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException('Cannot restore global Maquette reference uniqueness: duplicate references exist.');
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->dropUnique('properties_api_connection_reference_unique');
            $table->unique('maquette_reference', 'properties_maquette_reference_unique');
        });
    }
};
