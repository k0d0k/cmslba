<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom `cabang_id` pada tabel-tabel transaksi/inventaris
 * Commerce agar setiap dokumen terikat pada cabang (mitra) tertentu dan
 * laporan dapat difilter per cabang.
 */
return new class extends Migration
{
    /** @var array<int,string> */
    private array $tables = [
        'ecommerce_selling_headers',
        'ecommerce_buying_headers',
        'ecommerce_storage',
        'ecommerce_stock_batches',
        'ecommerce_stock_movements',
        'ecommerce_return_header',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'cabang_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('cabang_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'cabang_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('cabang_id');
            });
        }
    }
};
