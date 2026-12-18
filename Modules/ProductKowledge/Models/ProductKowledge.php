<?php

namespace Modules\ProductKowledge\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductKowledge extends Model
{
    use HasSlug;

    protected $connection = 'central';

    protected $table = 'product_kowledges';

    protected $fillable = ['slug', 'lang_id', 'group_key', 'brand_id', 'question', 'answer', 'attachment', 'is_active', 'created_by'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public $slug_source = 'question';

    protected static function booted(): void
    {
        // created_by diisi otomatis dari user yang sedang login.
        static::creating(function (ProductKowledge $model) {
            if (blank($model->created_by) && auth()->check()) {
                $model->created_by = (string) auth()->id();
            }
        });
    }

    /** Brand terkait (product_kowledges.brand_id -> brands.id). */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(\Modules\Brand\Models\Brand::class, 'brand_id');
    }

    /** User pembuat data. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\Modules\User\Models\User::class, 'created_by');
    }
}
