<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baris penjualan e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_sellings.
 *
 * Relasi (lihat diagram ER):
 *  - uses -> fifo()
 */
class Selling extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_sellings';

    protected $fillable = [
        'selling_header_id', 'product_id', 'qty', 'price',
        'discount', 'tax', 'subtotal', 'notes',
    ];

    protected $casts = [
        'qty'      => 'decimal:2',
        'price'    => 'decimal:2',
        'discount' => 'decimal:2',
        'tax'      => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function sellingHeader(): BelongsTo
    {
        return $this->belongsTo(SellingHeader::class, 'selling_header_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Baris penjualan memakai alokasi batch (uses). */
    public function fifo(): HasMany
    {
        return $this->hasMany(SellingFifo::class, 'selling_id');
    }
}
