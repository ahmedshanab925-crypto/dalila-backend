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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('subtitle')->nullable();
            $table->string('brand')->default('DALILA');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_best_seller')->default(false);
            $table->boolean('is_draft')->default(false);
            $table->timestamps();

            $table->index(['is_visible', 'is_draft']);
            $table->index('is_best_seller');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
