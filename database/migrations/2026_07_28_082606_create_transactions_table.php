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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            // Référence unique de la transaction
            $table->string('reference')->unique();

            // Lien vers l'acheteur (prospect ou client existant)
            $table->foreignId('client_id')
                ->constrained()
                ->cascadeOnDelete();

            // Bien vendu
            $table->foreignId('property_id')
                ->constrained()
                ->cascadeOnDelete();

            // Commercial responsable
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Rendez-vous d'origine (optionnel)
            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Pipeline commercial
            $table->enum('status', [
                'prospect',
                'negociation',
                'reservation',
                'contrat_signe',
                'paiement',
                'vendu',
                'annule',
            ])->default('prospect');

            // Montants
            $table->decimal('sale_price', 14, 2);
            $table->decimal('reservation_amount', 14, 2)->nullable();

            // Dates clés
            $table->date('contract_signed_at')->nullable();
            $table->date('payment_completed_at')->nullable();
            $table->date('sold_at')->nullable();

            // Notes
            $table->text('notes')->nullable();

            // Créé par
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
