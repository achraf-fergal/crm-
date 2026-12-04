<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('reference', 50)->nullable()->unique()->after('id');
            $table->foreignId('assigned_to')
                ->nullable()
                ->after('client_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->date('preferred_date')->nullable()->after('message');
            $table->time('preferred_time')->nullable()->after('preferred_date');
        });

        $this->fillExistingReferences();
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn('reference');
            $table->dropForeign(['assigned_to']);
            $table->dropColumn('assigned_to');
            $table->dropColumn('preferred_date');
            $table->dropColumn('preferred_time');
        });
    }

    private function fillExistingReferences(): void
    {
        foreach (DB::table('inquiries')->get(['id']) as $inquiry) {
            DB::table('inquiries')
                ->where('id', $inquiry->id)
                ->update(['reference' => 'INQ-'.str_pad($inquiry->id, 6, '0', STR_PAD_LEFT)]);
        }
    }
};
