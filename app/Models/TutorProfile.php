<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TutorProfile extends Model
{

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'country',
        'timezone',
        'languages',
        'education_background',
        'certifications',
        'about_me',
        'photo_path',
        'video_path',
        'lesson_timezone',
        'lesson_price',
        'experience_range'
    ];


    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'tutor_subjects');
    }

    public function availabilities()
    {
        return $this->hasMany(Availability::class);
    }

}
