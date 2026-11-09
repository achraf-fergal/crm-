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
        Schema::create('client_fields', function (Blueprint $table) {

            $table->id();

            $table->string('name');

            $table->string('slug')->unique();

            $table->enum('type', [
                'text',
                'textarea',
                'number',
                'date',
                'email',
                'phone',
                'select',
                'checkbox',
            ]);

            $table->json('options')->nullable();

            $table->boolean('required')->default(false);

            $table->boolean('status')->default(true);

            $table->integer('sort_order')->default(0);

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_fields');
    }
};
