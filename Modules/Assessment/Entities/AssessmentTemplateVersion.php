<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentTemplateVersion extends Model
{
    use HasUlids;

    protected $table = 'assessment_template_versions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'published_at' => 'datetime'];
    }

    public function template()
    {
        return $this->belongsTo(AssessmentTemplate::class, 'template_id');
    }

    public function sections()
    {
        return $this->hasMany(AssessmentSection::class, 'template_version_id')->orderBy('sort_order');
    }

    public function assessments()
    {
        return $this->hasMany(PatientAssessment::class, 'template_version_id');
    }
}
