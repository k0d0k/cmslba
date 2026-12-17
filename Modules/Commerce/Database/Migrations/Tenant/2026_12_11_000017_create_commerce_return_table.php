<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian barang retur pada database mitra (tenant).
 * Struktur field mengikuti ecommerce_sellings (FK: return_header_id).
 */
return new class extends Migration
{
    /**
     * Koneksi database mitra (tenant) agar tabel ecommerce_return selalu
     * dibuat pada database tenant, terlepas dari flag --database.
     */
    protected $connection = 'tenant';

    public function up(): void
    {
        if (Schema::connection('tenant')->hasTable('ecommerce_return')) {
            return;
        }

        Schema::connection('tenant')->create('ecommerce_return', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_header_id')
                ->constrained('ecommerce_return_header')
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
        Schema::dropIfExists('ecommerce_return');
    }
};
