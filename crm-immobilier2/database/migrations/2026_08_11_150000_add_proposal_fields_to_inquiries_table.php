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
        Schema::table('inquiries', function (Blueprint $table) {
            $table->date('proposed_date')->nullable()->after('preferred_time');
            $table->time('proposed_time')->nullable()->after('proposed_date');
            $table->text('proposed_message')->nullable()->after('proposed_time');
            $table->text('cancellation_reason')->nullable()->after('proposed_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn(['proposed_date', 'proposed_time', 'proposed_message', 'cancellation_reason']);
        });
    }
};
