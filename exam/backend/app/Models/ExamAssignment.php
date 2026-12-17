<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class ExamAssignment extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'exam_id', 'assignable_type', 'assignable_id', 'access_code'];
}
