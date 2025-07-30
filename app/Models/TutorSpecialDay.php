<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TutorSpecialDay extends Model
{
    use HasFactory;

    protected $fillable = ['tutor_profile_id', 'date', 'type', 'note'];

    protected $casts = [
        'date' => 'date',
    ];

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }
}
