<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gambar produk e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_product_images.
 */
class ProductImage extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_product_images';

    protected $fillable = [
        'product_id', 'image', 'alt_text', 'sort_order', 'is_primary',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
