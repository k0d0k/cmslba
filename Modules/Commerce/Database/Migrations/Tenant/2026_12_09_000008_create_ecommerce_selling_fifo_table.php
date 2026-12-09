<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_selling_fifo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('selling_id')
                ->constrained('ecommerce_sellings')
                ->restrictOnDelete();
            $table->foreignId('stock_batch_id')
                ->constrained('ecommerce_stock_batches')
                ->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index('selling_id');
            $table->index('stock_batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_selling_fifo');
    }
};
