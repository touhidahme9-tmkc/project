<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudentGroup extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['institution_id', 'name', 'description'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_group_members');
    }
}
