<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_buyings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buying_header_id')
                ->constrained('ecommerce_buying_headers')
                ->restrictOnDelete();
            $table->foreignId('product_id')
                ->constrained('ecommerce_products')
                ->restrictOnDelete();
            $table->decimal('qty', 18, 2)->default(0);
            $table->decimal('price', 18, 2)->default(0);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('tax', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_buyings');
    }
};
