<?php

namespace Modules\Commerce\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Produk e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_products.
 *
 * Relasi (lihat diagram ER):
 *  - has      -> stockBatches()
 *  - tracks   -> stockMovements()
 */
class Product extends Model
{
    use HasSlug;
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'ecommerce_products';

    protected $fillable = [
        'sku', 'barcode', 'name', 'slug', 'description', 'image',
        'purchase_price', 'selling_price', 'weight', 'stock', 'min_stock',
        'is_active',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price'  => 'decimal:2',
        'weight'         => 'decimal:2',
        'stock'          => 'decimal:2',
        'min_stock'      => 'decimal:2',
        'is_active'      => 'boolean',
    ];

    public $slug_source = 'name';

    /** Produk memiliki banyak batch stok (has). */
    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class, 'product_id');
    }

    /** Produk melacak pergerakan stok (tracks). */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id');
    }

    public function buyings(): HasMany
    {
        return $this->hasMany(Buying::class, 'product_id');
    }

    public function sellings(): HasMany
    {
        return $this->hasMany(Selling::class, 'product_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(CommerceReturn::class, 'product_id');
    }
}
