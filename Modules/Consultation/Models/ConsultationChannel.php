<?php

namespace Modules\Consultation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master kanal konsultasi pada database mitra (tenant).
 * Contoh isi: Tatap Muka, Chat SINA, Tele-Konsultasi.
 */
class ConsultationChannel extends Model
{
    protected $connection = 'tenant';

    protected $table = 'consultations_channels';

    protected $fillable = ['name'];

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'channel_id');
    }
}
