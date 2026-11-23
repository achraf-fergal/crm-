<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_api_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('name', 150);
            $table->string('provider', 32)->default('maquette');
            $table->string('base_url', 500);
            $table->string('status_url', 500)->nullable();
            $table->enum('endpoint_mode', ['v1'])->default('v1');
            $table->longText('credentials')->nullable();
            $table->enum('publication_status', ['draft', 'published', 'paused', 'archived'])->default('draft');
            $table->enum('health_status', ['unknown', 'healthy', 'failed'])->default('unknown');
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_error_code', 100)->nullable();
            $table->string('last_error_message', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'publication_status'], 'project_api_connections_project_publication_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_api_connections');
    }
};
