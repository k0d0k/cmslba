<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Baris retur barang e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_return.
 *
 * Relasi (lihat diagram ER):
 *  - tracks -> stockMovements()  (pengurangan stok via mutasi `out`)
 */
class CommerceReturn extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_return';

    protected $fillable = [
        'return_header_id', 'product_id', 'qty', 'price',
        'discount', 'tax', 'subtotal', 'notes',
    ];

    protected $casts = [
        'qty'      => 'decimal:2',
        'price'    => 'decimal:2',
        'discount' => 'decimal:2',
        'tax'      => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function returnHeader(): BelongsTo
    {
        return $this->belongsTo(CommerceReturnHeader::class, 'return_header_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Mutasi stok yang ditimbulkan baris retur (ecommerce_stock_movements). */
    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
