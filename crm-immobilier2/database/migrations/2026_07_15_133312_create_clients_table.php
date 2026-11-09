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
        Schema::create('clients', function (Blueprint $table) {

            $table->id();

            // Référence unique du client/prospect
            $table->string('reference')->unique()->nullable();

            // Informations personnelles
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();

            // Informations immobilières
            $table->decimal('budget', 12, 2)->default(0);

            $table->foreignId('property_type_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('city')->nullable();
            $table->text('address')->nullable();

            // Prospect ou Client
            $table->enum('status', ['prospect', 'client'])
                ->default('prospect');

            // Informations commerciales
            $table->string('source')->nullable();
            $table->date('last_contact_at')->nullable();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Notes
            $table->text('notes')->nullable();

            // Créé par
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
