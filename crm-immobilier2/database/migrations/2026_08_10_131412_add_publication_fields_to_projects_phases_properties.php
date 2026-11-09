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
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_published')->default(false)->after('status');
            $table->timestamp('published_at')->nullable()->after('is_published');
            $table->boolean('is_featured')->default(false)->after('published_at');
        });

        Schema::table('phases', function (Blueprint $table) {
            $table->boolean('is_published')->default(false)->after('status');
            $table->timestamp('published_at')->nullable()->after('is_published');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('is_published')->default(false)->after('property_status_id');
            $table->timestamp('published_at')->nullable()->after('is_published');
            $table->boolean('is_featured')->default(false)->after('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'published_at', 'is_featured']);
        });

        Schema::table('phases', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'published_at']);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'published_at', 'is_featured']);
        });
    }
};
