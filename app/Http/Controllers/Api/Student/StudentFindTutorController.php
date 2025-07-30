<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class StudentFindTutorController extends Controller
{
    use ApiResponse;
    public function index(){
        $tutors =  User::query()->with('tutorProfile','tutorProfile.subjects','tutorProfile.availabilities','tutorProfile.specialDays','tutorProfile.lessons','tutorProfile.specialties','tutorProfile.reviews')->where('role','tutor')->get();

        if($tutors->isEmpty()){
            return $this->error([],'Tutors Not found.',404);
        }

        return $this->success($tutors,'All tutors',200);
    }


    public function tutorDetails($id){
        $tutor =  User::with('tutorProfile','tutorProfile.subjects','tutorProfile.availabilities','tutorProfile.specialDays','tutorProfile.lessons','tutorProfile.specialties','tutorProfile.reviews')->whereHas('tutorProfile')->find($id);

        if(!$tutor){
            return $this->error([],'Tutor details Not found.',404);
        }

        return $this->success($tutor,'Tutor details',200);
    }
}
