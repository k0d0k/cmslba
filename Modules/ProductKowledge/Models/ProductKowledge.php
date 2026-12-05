<?php

namespace Modules\ProductKowledge\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class ProductKowledge extends Model
{
    use HasSlug;

    protected $connection = 'central';

    protected $table = 'product_kowledges';

    protected $fillable = ['slug', 'brand_id', 'question', 'answer', 'attachment', 'is_active'];

    protected $casts = [
        
    ];

    public $slug_source = 'brand_id';
}