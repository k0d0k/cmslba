<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Supplier e-commerce pada database mitra (tenant).
 * Tabel: ecommerce_supplier.
 *
 * Direferensikan oleh ecommerce_buying_headers.supplier_id.
 */
class Supplier extends Model
{
    protected $connection = 'tenant';

    protected $table = 'ecommerce_supplier';

    protected $fillable = [
        'name', 'phone', 'email', 'pic', 'jobtitle', 'notes', 'created_by',
    ];
}
