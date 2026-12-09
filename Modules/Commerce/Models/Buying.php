<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Baris pembelian e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_buyings.
 *
 * Relasi (lihat diagram ER):
 *  - creates -> stockBatch()
 */
class Buying extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_buyings';

    protected $fillable = [
        'buying_header_id', 'product_id', 'expired_date', 'satuan', 'qty', 'price',
        'discount', 'tax', 'subtotal', 'notes',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'qty'      => 'decimal:2',
        'price'    => 'decimal:2',
        'discount' => 'decimal:2',
        'tax'      => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function buyingHeader(): BelongsTo
    {
        return $this->belongsTo(BuyingHeader::class, 'buying_header_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Baris pembelian membuat satu batch stok (creates). */
    public function stockBatch(): HasOne
    {
        return $this->hasOne(StockBatch::class, 'buying_id');
    }
}
