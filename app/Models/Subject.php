<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['name','image'];

    public function tutorProfiles()
    {
        return $this->belongsToMany(TutorProfile::class, 'tutor_subjects');
    }

    public function studentProfiles()
    {
        return $this->belongsToMany(StudentProfile::class, 'student_profile_subjects');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }
}
