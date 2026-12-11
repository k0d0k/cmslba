<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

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
        'name', 'location', 'phone', 'pic', 'note', 'created_by',
    ];
}
