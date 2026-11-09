<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migre les sources des prospects existants (colonne clients.source -> client_source_id)
        $clientSources = DB::table('client_sources')->get(['id', 'name']);

        foreach ($clientSources as $source) {
            DB::table('clients')
                ->whereNull('client_source_id')
                ->whereRaw('LOWER(source) = LOWER(?)', [$source->name])
                ->update(['client_source_id' => $source->id]);
        }

        // Migre les statuts des biens existants (colonne properties.status -> property_status_id)
        $statusMapping = [
            1 => 'available',
            2 => 'reserved',
            3 => 'sold',
        ];

        foreach ($statusMapping as $oldStatus => $code) {
            $statusId = DB::table('property_statuses')->where('code', $code)->value('id');

            if ($statusId) {
                DB::table('properties')
                    ->whereNull('property_status_id')
                    ->where('status', $oldStatus)
                    ->update(['property_status_id' => $statusId]);
            }
        }

        // Pour les biens restants sans statut, appliquer le statut par défaut
        $defaultStatusId = DB::table('property_statuses')->where('is_default', true)->value('id')
            ?? DB::table('property_statuses')->value('id');

        if ($defaultStatusId) {
            DB::table('properties')
                ->whereNull('property_status_id')
                ->update(['property_status_id' => $defaultStatusId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rien à faire en reverse — les données ont déjà été migrées.
    }
};
