<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    public function studentProfile()
    {
        return $this->belongsTo(StudentProfile::class,'student_profile_id');
    }

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class,'tutor_profile_id');
    }

    public function lesson(){
        return $this->belongsTo(Lesson::class,'lesson_id');
    }



}
