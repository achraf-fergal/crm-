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
        Schema::table('transactions', function (Blueprint $table) {
            // Contrainte d'unicité sur inquiry_id :
            // Permet plusieurs enregistrements avec inquiry_id = NULL (transactions manuelles historiques)
            // Empêche strictement la création de transactions dupliquées pour une même demande.
            $table->unique('inquiry_id', 'transactions_inquiry_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_inquiry_id_unique');
        });
    }
};
