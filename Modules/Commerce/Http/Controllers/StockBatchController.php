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
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = StockBatch::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.stock_batches';
    protected string $menuKey = 'stock_batches';
    protected bool $hasCabang = false;

    /** Tabel batch stok dapat difilter per cabang. */
    protected bool $filterByCabang = true;

    protected function title(): string
    {
        return __('commerce.stock_batches');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'product_id', 'type' => 'relation', 'label' => __('commerce.product'), 'nullable' => false,
                'relation' => ['model' => Product::class, 'label' => 'name']],
            ['name' => 'buying_id', 'type' => 'relation', 'label' => __('commerce.buying_line'), 'nullable' => false,
                'relation' => ['model' => Buying::class, 'label' => 'id']],
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => __('commerce.branch'), 'nullable' => true,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'batch_number', 'type' => 'string', 'label' => __('commerce.batch_number'), 'nullable' => false, 'unique' => true],
            ['name' => 'received_at', 'type' => 'datetime', 'label' => __('commerce.received_at'), 'nullable' => false],
            ['name' => 'qty_in', 'type' => 'decimal', 'label' => __('commerce.qty_in'), 'nullable' => false, 'default' => 0],
            ['name' => 'qty_remaining', 'type' => 'decimal', 'label' => __('commerce.qty_remaining'), 'nullable' => false, 'default' => 0],
            ['name' => 'unit_cost', 'type' => 'decimal', 'label' => __('commerce.unit_price'), 'nullable' => false, 'default' => 0],
            ['name' => 'status', 'type' => 'select', 'label' => __('commerce.status'), 'nullable' => false, 'default' => 'active',
                'options' => ['active' => __('commerce.status_active'), 'depleted' => __('commerce.status_depleted')]],
        ];
    }
}
