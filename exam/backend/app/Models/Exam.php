<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use SoftDeletes, BelongsToInstitution;

    protected $fillable = [
        'institution_id', 'academic_session_id', 'subject_id', 'created_by',
        'title', 'code', 'category', 'description', 'instructions', 'cover_image_url',
        'schedule_mode', 'starts_at', 'ends_at', 'duration_minutes',
        'grace_period_minutes', 'timezone', 'total_marks', 'passing_percentage',
        'status', 'requires_access_code', 'access_code', 'published_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'published_at' => 'datetime',
        'total_marks' => 'decimal:2',
        'passing_percentage' => 'decimal:2',
        'requires_access_code' => 'boolean',
    ];

    protected $hidden = ['access_code'];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ExamSection::class)->orderBy('sort_order');
    }

    public function examQuestions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(ExamSetting::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
