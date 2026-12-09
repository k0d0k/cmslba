<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian stok manual (restock) tidak selalu berasal dari dokumen
 * pembelian, sehingga `buying_id` pada batch stok harus boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_stock_batches', function (Blueprint $table) {
            $table->foreignId('buying_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_stock_batches', function (Blueprint $table) {
            $table->foreignId('buying_id')
                ->nullable(false)
                ->change();
        });
    }
};
