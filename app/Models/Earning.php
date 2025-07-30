<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Earning extends Model
{
    use HasFactory;

    protected $fillable = [
        'tutor_profile_id', 'lesson_id', 'amount', 'status'
    ];

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}

