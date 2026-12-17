<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gudang/penyimpanan e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_storage.
 *
 * Direferensikan oleh ecommerce_buying_headers.gudang.
 */
class Storage extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_storage';

    protected $fillable = [
        'name', 'location', 'phone', 'pic', 'note', 'cabang_id', 'created_by',
    ];

    /** Cabang pemilik gudang (cabangs). */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\Modules\Cabang\Models\Cabang::class, 'cabang_id');
    }
}
