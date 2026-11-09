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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            $table->enum('type', ['advertising', 'promotion', 'event', 'email', 'social_media', 'portal', 'other'])
                ->default('advertising');
            $table->enum('channel', ['facebook', 'instagram', 'google', 'whatsapp', 'email', 'website', 'phone', 'agency', 'other'])
                ->default('other');

            $table->decimal('budget', 14, 2)->default(0);

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->enum('status', ['draft', 'planned', 'active', 'completed', 'cancelled'])
                ->default('draft');

            $table->string('target_audience')->nullable();
            $table->string('landing_url')->nullable();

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
        Schema::dropIfExists('campaigns');
    }
};
