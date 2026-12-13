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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand')->default('DALILA');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedTinyInteger('discount_percentage')->default(0);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->enum('stock_status', ['available', 'sold_out'])->default('available');
            $table->unsignedInteger('sales_count')->default(0);
            $table->json('colors')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_best_seller')->default(false);
            $table->boolean('is_draft')->default(false);
            $table->timestamps();

            $table->index(['is_visible', 'is_draft']);
            $table->index('is_best_seller');
            $table->index('stock_status');
            $table->index('sales_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
