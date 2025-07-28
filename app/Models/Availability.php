<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Availability extends Model
{

    protected $fillable = [
        'tutor_profile_id',
        'day_id'
    ];



    public function slots()
    {
        return $this->hasMany(AvailabilitySlot::class);
    }

}
