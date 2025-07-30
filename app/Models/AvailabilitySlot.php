<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AvailabilitySlot extends Model
{
    use HasFactory;

    protected $fillable = ['availability_id', 'from_slot_id', 'to_slot_id'];

    public function availability()
    {
        return $this->belongsTo(Availability::class);
    }

    public function fromSlot()
    {
        return $this->belongsTo(Slot::class, 'from_slot_id');
    }

    public function toSlot()
    {
        return $this->belongsTo(Slot::class, 'to_slot_id');
    }
}

