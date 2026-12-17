<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class ReevaluationRequest extends Model
{
    use BelongsToInstitution;

    protected $fillable = [
        'institution_id', 'result_id', 'student_id', 'reason', 'status',
        'previous_marks', 'revised_marks', 'reviewed_by', 'admin_remarks', 'reviewed_at',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];
}
