<?php

namespace Modules\ItemPemeriksaan\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class ItemPemeriksaan extends Model
{
    use HasSlug;

    protected $connection = 'central';

    protected $table = 'item_pemeriksaans';

    protected $fillable = ['slug', 'name', 'short', 'is_active'];

    protected $casts = [
        
    ];

    public $slug_source = 'name';
}