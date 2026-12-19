<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentSection extends AssessmentModel
{
    use HasUlids;

    protected $table = 'assessment_sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_repeatable' => 'boolean'];
    }

    public function version()
    {
        return $this->belongsTo(AssessmentTemplateVersion::class, 'template_version_id');
    }

    public function questions()
    {
        return $this->hasMany(AssessmentQuestion::class, 'section_id')->orderBy('sort_order');
    }

    /**
     * Nama bagian sesuai locale aktif (id/en/ms) dengan fallback ke
     * terjemahan Indonesia lalu kolom `name` lama.
     */
    public function translatedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $localized = $this->{'name_' . $locale} ?? null;

        return $localized
            ?: ($this->name_id
                ?: ($this->name
                    ?: ($this->name_en
                        ?: ($this->name_ms ?: (string) $this->code))));
    }
}
