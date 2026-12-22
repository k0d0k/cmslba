<?php

namespace Modules\Lba\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Models\User;

/**
 * Hasil analisis AI (SINA) atas data Observasi Mikroskop + Hasil Asesmen
 * Indikator pada sebuah pemeriksaan LBA.
 */
class LbaExaminationAi extends Model
{
    use HasUlids;

    protected $connection = 'tenant';

    protected $table = 'lba_examinations_ai';

    /** Status hasil analisis AI yang dipakai pada laporan/review. */
    public const STATUS_ACTIVE = 'active';

    /** Status hasil analisis AI yang hanya tersimpan sebagai riwayat. */
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'examination_id', 'patient_id', 'provider', 'model_name', 'prompt',
        'content', 'usage', 'credits', 'balance_after', 'requested_by', 'status',
    ];

    protected $casts = [
        'usage'         => 'array',
        'credits'       => 'integer',
        'balance_after' => 'integer',
    ];

    public function examination(): BelongsTo
    {
        return $this->belongsTo(LbaExamination::class, 'examination_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
