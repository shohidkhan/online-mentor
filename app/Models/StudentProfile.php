<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'country',
        'timezone',
        'languages',
        'subjects',
        'custom_subject',
        'current_level',
        'learning_goal',
        'preferred_learning_style',
        'previous_learning_experience',
        'preferred_lesson_time',
        'lesson_frequency',
        'lesson_duration',
    ];

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'student_profile_subjects');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

}



