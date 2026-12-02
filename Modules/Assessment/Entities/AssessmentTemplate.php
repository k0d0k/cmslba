<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentTemplate extends Model
{
    use HasUlids;

    protected $table = 'assessment_templates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'published_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(AssessmentCategory::class, 'category_id');
    }

    public function versions()
    {
        return $this->hasMany(AssessmentTemplateVersion::class, 'template_id')->orderByDesc('version');
    }

    public function assessments()
    {
        return $this->hasMany(PatientAssessment::class, 'template_id');
    }
}
