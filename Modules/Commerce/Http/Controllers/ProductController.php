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
    protected string $model = Product::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.products';
    protected string $menuKey = 'products';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Produk';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'sku', 'type' => 'string', 'label' => 'SKU', 'nullable' => false, 'unique' => true],
            ['name' => 'barcode', 'type' => 'string', 'label' => 'Barcode', 'nullable' => true],
            ['name' => 'name', 'type' => 'string', 'label' => 'Nama', 'nullable' => false],
            ['name' => 'slug', 'type' => 'string', 'label' => 'Slug', 'nullable' => true, 'unique' => true],
            ['name' => 'description', 'type' => 'text', 'label' => 'Deskripsi', 'nullable' => true],
            ['name' => 'image', 'type' => 'image', 'label' => 'Gambar', 'nullable' => true],
            ['name' => 'purchase_price', 'type' => 'decimal', 'label' => 'Harga Beli', 'nullable' => false, 'default' => 0],
            ['name' => 'selling_price', 'type' => 'decimal', 'label' => 'Harga Jual', 'nullable' => false, 'default' => 0],
            ['name' => 'weight', 'type' => 'decimal', 'label' => 'Berat', 'nullable' => true, 'default' => 0],
            ['name' => 'stock', 'type' => 'decimal', 'label' => 'Stok', 'nullable' => false, 'default' => 0],
            ['name' => 'min_stock', 'type' => 'decimal', 'label' => 'Stok Minimum', 'nullable' => false, 'default' => 0],
            ['name' => 'is_active', 'type' => 'boolean', 'label' => 'Aktif', 'nullable' => false],
        ];
    }
}
