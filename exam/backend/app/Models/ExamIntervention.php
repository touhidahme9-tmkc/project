<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class ExamIntervention extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'exam_attempt_id', 'performed_by', 'action', 'parameters', 'reason'];

    protected $casts = ['parameters' => 'array'];
}
