<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('property_attributes') || Schema::hasColumn('property_attributes', 'is_public')) {
            return;
        }

        Schema::table('property_attributes', function (Blueprint $table): void {
            $table->boolean('is_public')->default(false);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('property_attributes') && Schema::hasColumn('property_attributes', 'is_public')) {
            Schema::table('property_attributes', function (Blueprint $table): void {
                $table->dropColumn('is_public');
            });
        }
    }
};
