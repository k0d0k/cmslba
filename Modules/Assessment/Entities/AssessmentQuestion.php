<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentQuestion extends Model
{
    use HasUlids;

    protected $table = 'assessment_questions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['validation_rules' => 'array', 'conditional_rules' => 'array', 'is_required' => 'boolean', 'is_active' => 'boolean'];
    }

    public function section()
    {
        return $this->belongsTo(AssessmentSection::class, 'section_id');
    }

    public function options()
    {
        return $this->hasMany(AssessmentOption::class, 'question_id')->orderBy('sort_order');
    }

    public function answers()
    {
        return $this->hasMany(AssessmentAnswer::class, 'question_id');
    }
}
