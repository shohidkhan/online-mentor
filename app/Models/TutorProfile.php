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
        'city',
        'bio',
        'timezone',
        'native_languages',
        'education_background',
        'certifications',
        'about_me',
        'photo_path',
        'video_path',
        'lesson_timezone',
        'lesson_price',
        'experience_range',
        'second_languages',
        'stripe_account_status',
        'stripe_account_id'
    ];

    protected $casts = [
        'lesson_price' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'tutor_subjects');
    }

    public function availabilities()
    {
        return $this->hasMany(Availability::class);
    }

    public function specialDays()
    {
        return $this->hasMany(TutorSpecialDay::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class);
    }

    public function specialities()
    {
        return $this->belongsToMany(Speciality::class, 'speciality_tutor_profile');
    }

}




