<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('property_status_id')
                ->nullable()
                ->after('status')
                ->constrained('property_statuses')
                ->nullOnDelete();
        });

        // Migre les statuts existants (1=Disponible, 2=Réservé, 3=Vendu)
        // vers les codes correspondants créés par le seeder.
        $mapping = [
            1 => 'available',
            2 => 'reserved',
            3 => 'sold',
        ];

        foreach ($mapping as $oldStatus => $code) {
            $statusId = DB::table('property_statuses')->where('code', $code)->value('id');

            if ($statusId) {
                DB::table('properties')
                    ->where('status', $oldStatus)
                    ->update(['property_status_id' => $statusId]);
            }
        }

        // Définit le statut par défaut pour les biens sans statut.
        $defaultId = DB::table('property_statuses')->where('is_default', true)->value('id')
            ?? DB::table('property_statuses')->value('id');

        if ($defaultId) {
            DB::table('properties')
                ->whereNull('property_status_id')
                ->update(['property_status_id' => $defaultId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropForeign(['property_status_id']);
            $table->dropColumn('property_status_id');
        });
    }
};
