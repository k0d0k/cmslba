<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Batch stok e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_stock_batches.
 *
 * Relasi (lihat diagram ER):
 *  - generates -> stockMovements()
 *  - allocated -> fifo()
 */
class StockBatch extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_stock_batches';

    protected $fillable = [
        'product_id', 'buying_id', 'cabang_id', 'batch_number', 'received_at',
        'qty_in', 'qty_remaining', 'unit_cost', 'status',
    ];

    protected $casts = [
        'received_at'   => 'datetime',
        'qty_in'        => 'decimal:2',
        'qty_remaining' => 'decimal:2',
        'unit_cost'     => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function buying(): BelongsTo
    {
        return $this->belongsTo(Buying::class, 'buying_id');
    }

    /** Cabang pemilik batch stok (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }

    /** Batch menghasilkan pergerakan stok (generates). */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'stock_batch_id');
    }

    /** Batch dialokasikan ke baris penjualan (allocated). */
    public function fifo(): HasMany
    {
        return $this->hasMany(SellingFifo::class, 'stock_batch_id');
    }
}
