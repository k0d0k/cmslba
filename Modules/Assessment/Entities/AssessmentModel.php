<?php

namespace Modules\Assessment\Entities;

use Illuminate\Database\Eloquent\Model;

abstract class AssessmentModel extends Model
{
    protected $connection = 'tenant';
}
