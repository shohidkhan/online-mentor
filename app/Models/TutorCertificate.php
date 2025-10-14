<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TutorCertificate extends Model
{

    protected $guarded = [];
    protected $table = 'tutor_certificates';

    public function tutorProfile()
    {
        return $this->belongsTo(TutorProfile::class);
    }
}