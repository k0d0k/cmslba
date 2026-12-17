<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\Buying;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\StockBatch;

/**
 * CRUD Batch Stok (ecommerce_stock_batches) pada database mitra.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class StockBatchController extends BaseCrudController
{
    protected string $model = StockBatch::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.stock_batches';
    protected string $menuKey = 'stock_batches';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Batch Stok';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'product_id', 'type' => 'relation', 'label' => 'Produk', 'nullable' => false,
                'relation' => ['model' => Product::class, 'label' => 'name']],
            ['name' => 'buying_id', 'type' => 'relation', 'label' => 'Baris Pembelian', 'nullable' => false,
                'relation' => ['model' => Buying::class, 'label' => 'id']],
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => 'Cabang', 'nullable' => true,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'batch_number', 'type' => 'string', 'label' => 'No. Batch', 'nullable' => false, 'unique' => true],
            ['name' => 'received_at', 'type' => 'datetime', 'label' => 'Diterima', 'nullable' => false],
            ['name' => 'qty_in', 'type' => 'decimal', 'label' => 'Qty Masuk', 'nullable' => false, 'default' => 0],
            ['name' => 'qty_remaining', 'type' => 'decimal', 'label' => 'Qty Tersisa', 'nullable' => false, 'default' => 0],
            ['name' => 'unit_cost', 'type' => 'decimal', 'label' => 'Harga Satuan', 'nullable' => false, 'default' => 0],
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'nullable' => false, 'default' => 'active',
                'options' => ['active' => 'Aktif', 'depleted' => 'Habis']],
        ];
    }
}
