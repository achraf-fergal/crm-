<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('building', 50)->nullable()->after('reference')->comment('IMMEBLE');
            $table->string('apartment_number', 50)->nullable()->after('building')->comment('APP / Numéro');
            $table->integer('floor')->nullable()->after('apartment_number')->comment('ETAGE');
            $table->string('architectural_type', 50)->nullable()->after('floor')->comment('TYPE (F2, F3, F4, MAG...)');
            $table->decimal('surface_habitable', 10, 2)->nullable()->after('surface')->comment('SUR_APP');
            $table->decimal('surface_terrasse', 10, 2)->nullable()->after('surface_habitable')->comment('SUR_TER');
            $table->decimal('surface_cadastrale', 10, 2)->nullable()->after('surface_terrasse')->comment('SUR_CAD');
            $table->string('t360', 100)->nullable()->after('surface_cadastrale')->comment('T360');
            $table->string('id_gesimo', 100)->nullable()->after('t360')->comment('ID GESIMO');
            $table->boolean('has_2d')->default(false)->after('id_gesimo')->comment('Plan 2D disponible');
            $table->boolean('has_3d')->default(false)->after('has_2d')->comment('Plan 3D disponible');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'building',
                'apartment_number',
                'floor',
                'architectural_type',
                'surface_habitable',
                'surface_terrasse',
                'surface_cadastrale',
                't360',
                'id_gesimo',
                'has_2d',
                'has_3d',
            ]);
        });
    }
};
