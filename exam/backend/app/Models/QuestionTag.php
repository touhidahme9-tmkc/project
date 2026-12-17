<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class QuestionTag extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'name'];
}
