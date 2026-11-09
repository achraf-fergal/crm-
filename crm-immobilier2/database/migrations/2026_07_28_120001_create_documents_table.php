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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();

            // Référence unique du document
            $table->string('reference')->unique();

            // Relation polymorphe vers le parent (client, bien, transaction, rendez-vous...)
            $table->morphs('documentable');

            // Catégorie de document
            $table->foreignId('document_category_id')
                ->constrained()
                ->cascadeOnDelete();

            // Informations du fichier
            $table->string('title');
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);

            // Notes
            $table->text('notes')->nullable();

            // Utilisateur qui a uploadé
            $table->foreignId('uploaded_by')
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
        Schema::dropIfExists('documents');
    }
};
