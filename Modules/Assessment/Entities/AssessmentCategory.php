<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentCategory extends AssessmentModel
{
    use HasUlids;

    protected $table = 'assessment_categories';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function templates()
    {
        return $this->hasMany(AssessmentTemplate::class, 'category_id');
    }
}
