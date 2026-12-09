<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alokasi FIFO batch untuk baris penjualan pada database mitra (tenant).
 * Tabel: ecommerce_selling_fifo.
 *
 * Tabel hanya memiliki kolom `created_at` (tanpa `updated_at`).
 */
class SellingFifo extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_selling_fifo';

    /** Tabel tidak memiliki kolom `updated_at`. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'selling_id', 'stock_batch_id', 'qty', 'unit_cost', 'total_cost',
    ];

    protected $casts = [
        'qty'        => 'decimal:2',
        'unit_cost'  => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function selling(): BelongsTo
    {
        return $this->belongsTo(Selling::class, 'selling_id');
    }

    public function stockBatch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
