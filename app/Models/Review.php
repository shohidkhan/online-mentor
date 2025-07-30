<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_id', 'student_profile_id', 'tutor_profile_id',
        'rating', 'comment'
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function studentProfile()
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }
}
