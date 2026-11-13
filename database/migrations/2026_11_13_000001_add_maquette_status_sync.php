<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->string('maquette_reference', 100)->nullable()->unique();
        });

        Schema::create('maquette_status_syncs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('crm_reference');
            $table->string('maquette_reference', 100)->nullable();
            $table->unsignedBigInteger('old_status_id')->nullable();
            $table->string('old_status_code')->nullable();
            $table->string('old_status_name')->nullable();
            $table->unsignedBigInteger('new_status_id');
            $table->string('new_status_code');
            $table->string('new_status_name');
            $table->char('etat', 1)->nullable();
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('http_outcome')->nullable();
            $table->string('failure_code')->nullable();
            $table->string('failure_message', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamps();
            $table->index(['property_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maquette_status_syncs');
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropUnique(['maquette_reference']);
            $table->dropColumn('maquette_reference');
        });
    }
};
