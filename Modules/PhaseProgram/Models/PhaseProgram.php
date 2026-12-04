<?php

namespace Modules\PhaseProgram\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class PhaseProgram extends Model
{
    use HasSlug;

    protected $connection = 'central';

    protected $table = 'phase_programs';

    protected $fillable = ['slug', 'name', 'is_active'];

    protected $casts = [
        
    ];

    public $slug_source = 'name';
}