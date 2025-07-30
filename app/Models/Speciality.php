<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Speciality extends Model
{
    protected $fillable = [
        'name'
    ];

    public function tutorProfiles()
    {
        return $this->belongsToMany(TutorProfile::class, 'speciality_tutor_profile');
    }

}
