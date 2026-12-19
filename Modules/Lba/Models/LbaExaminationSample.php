<?php

namespace Modules\Lba\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data pengambilan sampel LBA (satu per pemeriksaan).
 */
class LbaExaminationSample extends Model
{
    use HasUlids;

    protected $connection = 'tenant';

    protected $table = 'lba_examinations_sample';

    protected $fillable = [
        'examination_id', 'sample_type', 'collection_site', 'collected_at',
        'preparation_method', 'notes', 'collected_by',
    ];

    protected $casts = [
        'collected_at' => 'datetime',
    ];

    public function examination(): BelongsTo
    {
        return $this->belongsTo(LbaExamination::class, 'examination_id');
    }
}
