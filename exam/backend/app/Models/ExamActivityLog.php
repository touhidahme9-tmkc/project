<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class ExamActivityLog extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'exam_attempt_id', 'event_type', 'payload', 'ip_address', 'occurred_at'];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
    ];
}
