<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentSection extends Model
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
}
