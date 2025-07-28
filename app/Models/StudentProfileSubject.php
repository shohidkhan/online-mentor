<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfileSubject extends Model
{
    protected $fillable = [
        'student_profile_id',
        'subject_id'
    ];
}
