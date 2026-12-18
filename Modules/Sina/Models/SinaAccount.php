<?php

namespace Modules\Sina\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;

/**
 * Akun SINA (Open WebUI) milik seorang user (database pusat).
 *
 * Dibuat otomatis (auto-register) memakai email user saat pertama membuka Chat
 * SINA. Menyimpan password (terenkripsi) untuk login ulang dan token sesi (JWT)
 * agar percakapan diteruskan sebagai akun user tersebut.
 */
class SinaAccount extends Model
{
    protected $connection = 'central';

    protected $table = 'sina_accounts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'mitra_id',
        'email',
        'password',
        'token',
        'token_expires_at',
        'last_synced_at',
    ];

    protected $casts = [
        'password'         => 'encrypted',
        'token_expires_at' => 'datetime',
        'last_synced_at'   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SinaAccount $account) {
            $account->id ??= (string) Str::ulid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    /** True bila token sesi masih berlaku (dengan margin agar tidak kedaluwarsa di tengah jalan). */
    public function tokenValid(int $marginMinutes = 5): bool
    {
        return (bool) $this->token
            && $this->token_expires_at
            && $this->token_expires_at->isAfter(now()->addMinutes($marginMinutes));
    }
}
