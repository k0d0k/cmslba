<?php

namespace Modules\ItemPemeriksaan\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class ItemPemeriksaan extends Model
{
    use HasSlug;

    protected $connection = 'central';

    protected $table = 'item_pemeriksaans';

    protected $fillable = ['slug', 'name', 'name_id', 'name_en', 'name_ms', 'short', 'is_active'];

    protected $casts = [
        
    ];

    public $slug_source = 'name';

    protected static function booted(): void
    {
        // Kolom `name` (non-null) tetap diisi agar kode lama yang membacanya tetap
        // berjalan. Nilainya mengikuti terjemahan utama (Indonesia) bila tersedia.
        static::saving(function (self $model) {
            $model->name = $model->name_id ?: $model->name_en ?: $model->name_ms ?: $model->name;
        });
    }

    /**
     * Nama indikator sesuai locale aktif (id/en/ms) dengan fallback ke
     * terjemahan lain lalu ke kolom `name` lama.
     */
    public function translatedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return (string) (
            $this->{'name_' . $locale}
            ?: $this->name_id
            ?: $this->name_en
            ?: $this->name_ms
            ?: $this->name
        );
    }
}
