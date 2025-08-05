<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'tutor_profile_id', 'student_profile_id', 'subject_id',
        'type', 'date', 'start_time', 'end_time', 'meeting_url','google_event_id','status','price','duration'
    ];

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function studentProfile()
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function earning()
    {
        return $this->hasOne(Earning::class);
    }
}


