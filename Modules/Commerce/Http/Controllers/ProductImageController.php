<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\ProductImage;

/**
 * CRUD Gambar Produk (ecommerce_product_images) pada database mitra.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class ProductImageController extends BaseCrudController
{
    protected string $model = ProductImage::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.product_images';
    protected string $menuKey = 'product_images';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Gambar Produk';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'product_id', 'type' => 'relation', 'label' => 'Produk', 'nullable' => false,
                'relation' => ['model' => \Modules\Commerce\Models\Product::class, 'label' => 'name']],
            ['name' => 'image', 'type' => 'image', 'label' => 'Gambar', 'nullable' => false],
            ['name' => 'alt_text', 'type' => 'string', 'label' => 'Teks Alternatif', 'nullable' => true],
            ['name' => 'sort_order', 'type' => 'integer', 'label' => 'Urutan', 'nullable' => true, 'default' => 0],
            ['name' => 'is_primary', 'type' => 'boolean', 'label' => 'Utama', 'nullable' => false],
        ];
    }
}
