<?php

namespace Modules\Sina\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Mitra\Models\Mitra;

/**
 * Riwayat pemakaian kredit SINA AI (database pusat).
 */
class AiUsageRecord extends Model
{
    protected $connection = 'central';

    protected $table = 'ai_usage_records';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'mitra_id',
        'wallet_id',
        'patient_id',
        'examination_id',
        'cabang_id',
        'prompt',
        'content',
        'job_reference',
        'provider',
        'model_name',
        'model_version',
        'pricing_rule_ref',
        'unit_price_credits',
        'credit_units',
        'idempotency_key',
        'recorded_at',
    ];

    protected $casts = [
        'unit_price_credits' => 'integer',
        'credit_units'       => 'integer',
        'cabang_id'          => 'integer',
        'recorded_at'        => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (AiUsageRecord $record) {
            $record->id ??= (string) Str::ulid();
        });
    }

    /**
     * Riwayat percakapan tersimpan (memiliki jawaban) untuk mitra & pasien
     * tertentu, terbaru lebih dulu. Dipakai halaman chat SINA dan dashboard
     * pasien sebagai historikal di bawah form chat.
     *
     * @return \Illuminate\Support\Collection<int, AiUsageRecord>
     */
    public static function conversationHistory($mitraId, $patientId, int $limit = 50)
    {
        if (! $mitraId || ! $patientId) {
            return collect();
        }

        return static::query()
            ->where('mitra_id', $mitraId)
            ->where('patient_id', (string) $patientId)
            ->whereNotNull('content')
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(AiWallet::class, 'wallet_id');
    }
}
