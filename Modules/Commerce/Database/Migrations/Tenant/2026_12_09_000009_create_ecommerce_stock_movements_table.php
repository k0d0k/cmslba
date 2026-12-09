<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('ecommerce_products')
                ->restrictOnDelete();
            $table->foreignId('stock_batch_id')
                ->nullable()
                ->constrained('ecommerce_stock_batches')
                ->restrictOnDelete();
            $table->string('reference_type', 50);
            $table->unsignedBigInteger('reference_id');
            $table->enum('movement_type', ['in', 'out']);
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->decimal('balance_after', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('product_id');
            $table->index(['reference_type', 'reference_id'], 'ecom_movements_reference_idx');
            $table->index(['product_id', 'created_at'], 'ecom_movements_product_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_stock_movements');
    }
};
