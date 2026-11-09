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
        Schema::create('newsletters', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('subject');
            $table->longText('content');

            $table->enum('status', ['draft', 'scheduled', 'sending', 'sent', 'cancelled'])
                ->default('draft');

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            // Filtres de sélection des destinataires
            $table->json('filters')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });

        Schema::create('newsletter_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('newsletter_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('recipient_email');
            $table->string('recipient_name')->nullable();
            $table->morphs('recipient'); // client ou user

            $table->enum('status', ['pending', 'sent', 'failed'])
                ->default('pending');

            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('newsletter_logs');
        Schema::dropIfExists('newsletters');
    }
};
