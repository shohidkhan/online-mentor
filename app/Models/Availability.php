<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Availability extends Model
{
    use HasFactory;

    protected $fillable = ['tutor_profile_id', 'day_id'];

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function day()
    {
        return $this->belongsTo(Day::class);
    }

    public function slots()
    {
        return $this->hasMany(AvailabilitySlot::class);
    }
}

