<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pergerakan stok e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_stock_movements.
 *
 * Tabel hanya memiliki kolom `created_at` (tanpa `updated_at`).
 */
class StockMovement extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_stock_movements';

    /** Tabel tidak memiliki kolom `updated_at`. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id', 'stock_batch_id', 'cabang_id', 'reference_type', 'reference_id',
        'movement_type', 'qty', 'unit_cost', 'balance_after', 'notes', 'created_by',
    ];

    protected $casts = [
        'qty'           => 'decimal:2',
        'unit_cost'     => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function stockBatch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }

    /** Cabang pemilik mutasi stok (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }
}
