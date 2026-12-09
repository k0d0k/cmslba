<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\StockBatch;
use Modules\Commerce\Models\StockMovement;

/**
 * Daftar pergerakan stok (ecommerce_stock_movements) pada database mitra.
 * Bersifat baca-saja (view + export); tanpa form tambah/ubah.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class StockMovementController extends BaseCrudController
{
    protected string $model = StockMovement::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.stock_movements';
    protected string $menuKey = 'stock_movements';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Mutasi Stok';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'product_id', 'type' => 'relation', 'label' => 'Produk', 'nullable' => false,
                'relation' => ['model' => Product::class, 'label' => 'name']],
            ['name' => 'stock_batch_id', 'type' => 'relation', 'label' => 'Batch Stok', 'nullable' => true,
                'relation' => ['model' => StockBatch::class, 'label' => 'batch_number']],
            ['name' => 'movement_type', 'type' => 'select', 'label' => 'Tipe', 'nullable' => false,
                'options' => ['in' => 'Masuk', 'out' => 'Keluar']],
            ['name' => 'qty', 'type' => 'decimal', 'label' => 'Qty', 'nullable' => false, 'default' => 0],
            ['name' => 'unit_cost', 'type' => 'decimal', 'label' => 'Harga Satuan', 'nullable' => false, 'default' => 0],
            ['name' => 'balance_after', 'type' => 'decimal', 'label' => 'Saldo Akhir', 'nullable' => false, 'default' => 0],
            ['name' => 'reference_type', 'type' => 'string', 'label' => 'Referensi', 'nullable' => false],
            ['name' => 'reference_id', 'type' => 'integer', 'label' => 'ID Referensi', 'nullable' => false],
            ['name' => 'notes', 'type' => 'text', 'label' => 'Catatan', 'nullable' => true],
            ['name' => 'created_at', 'type' => 'datetime', 'label' => 'Waktu', 'nullable' => true],
        ];
    }
}
