<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'code', 'email', 'phone', 'address', 'logo_url',
        'primary_color', 'status', 'subscription_plan', 'subscription_expires_at',
    ];

    protected $casts = [
        'subscription_expires_at' => 'datetime',
    ];

    public function settings(): HasOne
    {
        return $this->hasOne(InstitutionSetting::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function examiners(): HasMany
    {
        return $this->hasMany(Examiner::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
