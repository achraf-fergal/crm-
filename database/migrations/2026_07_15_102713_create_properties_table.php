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
        Schema::create('properties', function (Blueprint $table) {

            $table->id();

            // Tranche
            $table->foreignId('phase_id')
                ->constrained()
                ->cascadeOnDelete();

            // Type de bien
            $table->foreignId('property_type_id')
                ->constrained()
                ->cascadeOnDelete();

            // Informations générales
            $table->string('reference')->unique();

            $table->string('title');

            $table->text('description')->nullable();

            // Caractéristiques
            $table->decimal('surface', 10, 2);

            $table->decimal('price', 12, 2);

            /*
            1 = Disponible
            2 = Réservé
            3 = Vendu
            */

            $table->tinyInteger('status')->default(1);

            /*
            Paramètres dynamiques
            Exemple :
            {
                "Piscine":true,
                "Jardin":true,
                "Surface terrasse":25
            }
            */

            $table->json('dynamic_fields')->nullable();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
