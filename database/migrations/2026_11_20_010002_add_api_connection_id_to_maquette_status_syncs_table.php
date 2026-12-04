<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maquette_status_syncs', function (Blueprint $table): void {
            $table->foreignId('api_connection_id')
                ->nullable()
                ->after('property_id')
                ->constrained('project_api_connections')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maquette_status_syncs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('api_connection_id');
        });
    }
};
