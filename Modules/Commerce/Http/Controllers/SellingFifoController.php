<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\Selling;
use Modules\Commerce\Models\SellingFifo;
use Modules\Commerce\Models\StockBatch;

/**
 * Daftar alokasi FIFO penjualan (ecommerce_selling_fifo) pada database mitra.
 * Bersifat baca-saja (view + export); tanpa form tambah/ubah.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class SellingFifoController extends BaseCrudController
{
    protected string $model = SellingFifo::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.selling_fifo';
    protected string $menuKey = 'selling_fifo';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'FIFO Penjualan';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'selling_id', 'type' => 'relation', 'label' => 'Baris Penjualan', 'nullable' => false,
                'relation' => ['model' => Selling::class, 'label' => 'id']],
            ['name' => 'stock_batch_id', 'type' => 'relation', 'label' => 'Batch Stok', 'nullable' => false,
                'relation' => ['model' => StockBatch::class, 'label' => 'batch_number']],
            ['name' => 'qty', 'type' => 'decimal', 'label' => 'Qty', 'nullable' => false, 'default' => 0],
            ['name' => 'unit_cost', 'type' => 'decimal', 'label' => 'Harga Satuan', 'nullable' => false, 'default' => 0],
            ['name' => 'total_cost', 'type' => 'decimal', 'label' => 'Total HPP', 'nullable' => false, 'default' => 0],
            ['name' => 'created_at', 'type' => 'datetime', 'label' => 'Dibuat', 'nullable' => true],
        ];
    }
}
