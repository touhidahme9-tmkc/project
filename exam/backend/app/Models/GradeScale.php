<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'name', 'ranges', 'is_default'];

    protected $casts = [
        'ranges' => 'array',
        'is_default' => 'boolean',
    ];
}
