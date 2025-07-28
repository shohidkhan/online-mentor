<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvailabilitySlot extends Model
{
    protected $fillable = [
        'availability_id',
        'from_slot_id',
        'to_slot_id'
    ];
}
