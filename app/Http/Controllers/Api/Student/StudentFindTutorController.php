<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\AvailabilitySlot;
use App\Models\Slot;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class  StudentFindTutorController extends Controller
{
    use ApiResponse;
    public function index(Request $request){
       $query = User::query()
        ->with('tutorProfile','tutorProfile.subjects','tutorProfile.availabilities','tutorProfile.availabilities.slots.fromSlot','tutorProfile.specialities','tutorProfile.reviews')
        ->where('role','tutor')
        ->whereHas('tutorProfile', function($q) use ($request) {
            if ($request->filled('native_languages')) {
                $q->where('native_languages', 'like', "%{$request->native_languages}%");
            }
        });

        // Apply ordering
        if ($request->filled('sort') && in_array($request->sort, ['asc', 'desc'])) {
            $query->join('tutor_profiles', 'users.id', '=', 'tutor_profiles.user_id')
                ->orderBy('tutor_profiles.lesson_price', $request->sort)
                ->select('users.*'); // select only user fields to avoid duplication/conflicts
        }


        if ($request->filled('subject_id')) {
            $query->whereHas('tutorProfile.subjects', function ($q) use ($request) {
                $q->where('subject_id', $request->subject_id);
            });
        }
        if ($request->filled('speciality_id')) {
            $query->whereHas('tutorProfile.specialities', function ($q) use ($request) {
                $q->where('speciality_id', $request->speciality_id);
            });
        }





        $tutors = $query->get();

        foreach($tutors as $tutor){

            // return $tutor;
            $tutorData = $tutor->tutorProfile;
            // dd($tutorData);
            $tutorData->total_review  = $tutorData->reviews->count();
            $avg_review_rating = $tutorData->reviews->avg('rating');
            $tutorData->avg_review_rating = round($avg_review_rating,1);
        }

        if($tutors->isEmpty()){
            return $this->error([],'Tutors Not found.',404);
        }


        return $this->success($tutors,'All tutors',200);
    }




    public function tutorDetails($id){
        $tutor =  User::with('tutorProfile','tutorProfile.subjects','tutorProfile.certificates','tutorProfile.availabilities','tutorProfile.lessons','tutorProfile.specialities','tutorProfile.reviews','tutorProfile.availabilities.slots.fromSlot','tutorProfile.availabilities.slots.toSlot')->whereHas('tutorProfile')->find($id);

        // return $tutor;

        $tutor->total_review = $tutor->tutorProfile->reviews->count();
        $avg_review_rating = $tutor->tutorProfile->reviews->avg('rating');
        $tutor->avg_review_rating = round($avg_review_rating,1);
        if(!$tutor){
            return $this->error([],'Tutor details Not found.',404);
        }

        return $this->success($tutor,'Tutor details',200);
    }




    public function tutorSchedules($id){
        $tutorSchedules =  Availability::where('tutor_profile_id',$id)->with('day','tutorProfile','tutorProfile.user')->get();

        if($tutorSchedules->isEmpty()){
            return $this->error([],'Tutor schedules Not found.',404);
        }

        return $this->success($tutorSchedules,'Tutor schedules',200);
    }



    public function tutorScheduleSlots($tutor_profile_id,$id){

        $slots =  AvailabilitySlot::with('fromSlot','toSlot','availability','availability.tutorProfile','availability.tutorProfile.user')->where('availability_id',$id)
        ->whereHas('availability.tutorProfile',function($query) use ($tutor_profile_id){
            $query->where('id',$tutor_profile_id);
        })->get();

        if($slots->isEmpty()){
            return $this->error([],'Slots Not found.',404);
        }

        return $this->success($slots,'Slots',200);
    }
}
