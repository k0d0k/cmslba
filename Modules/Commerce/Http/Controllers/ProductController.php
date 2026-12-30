<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\Product;

/**
 * CRUD Produk (ecommerce_products) pada database mitra.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class ProductController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = Product::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.products';
    protected string $menuKey = 'products';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('commerce.products');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'sku', 'type' => 'string', 'label' => __('commerce.report_sku'), 'nullable' => false, 'unique' => true],
            ['name' => 'barcode', 'type' => 'string', 'label' => __('commerce.barcode'), 'nullable' => true],
            ['name' => 'name', 'type' => 'string', 'label' => __('common.name'), 'nullable' => false],
            ['name' => 'slug', 'type' => 'string', 'label' => 'Slug', 'nullable' => true, 'unique' => true, 'hide_in_form' => true],
            ['name' => 'description', 'type' => 'text', 'label' => __('common.description'), 'nullable' => true],
            ['name' => 'image', 'type' => 'image', 'label' => __('common.image'), 'nullable' => true],
            ['name' => 'purchase_price', 'type' => 'decimal', 'label' => __('commerce.purchase_price'), 'nullable' => false, 'default' => 0],
            ['name' => 'selling_price', 'type' => 'decimal', 'label' => __('commerce.selling_price'), 'nullable' => false, 'default' => 0],
            ['name' => 'weight', 'type' => 'decimal', 'label' => __('commerce.weight'), 'nullable' => true, 'default' => 0],
            ['name' => 'stock', 'type' => 'decimal', 'label' => __('commerce.stock'), 'nullable' => false, 'default' => 0],
            ['name' => 'min_stock', 'type' => 'decimal', 'label' => __('commerce.min_stock'), 'nullable' => false, 'default' => 0],
            ['name' => 'is_active', 'type' => 'boolean', 'label' => __('commerce.status_active'), 'nullable' => false],
        ];
    }
}
