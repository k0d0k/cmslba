<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('ecommerce_products')
                ->restrictOnDelete();
            $table->foreignId('buying_id')
                ->constrained('ecommerce_buyings')
                ->restrictOnDelete();
            $table->string('batch_number', 100)->unique();
            $table->dateTime('received_at');
            $table->decimal('qty_in', 18, 2)->default(0);
            $table->decimal('qty_remaining', 18, 2)->default(0);
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            // Satu baris detail pembelian menghasilkan satu batch FIFO.
            $table->unique('buying_id');
            $table->index(['product_id', 'status', 'received_at', 'id'], 'ecom_batches_fifo_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_stock_batches');
    }
};
