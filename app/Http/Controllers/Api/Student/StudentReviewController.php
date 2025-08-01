<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Review;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentReviewController extends Controller
{
    use ApiResponse;


    public function index(){
        $reviews =  Review::with('studentProfile','studentProfile.user')->all();

        if($reviews->isEmpty()){
            return $this->error([],'Reviews Not found.',404);
        }
        if($reviews){
            return $this->success($reviews,'Reviews fetched successfully',200);
        }
    }


    public function store(Request $request){
        $validator = Validator::make($request->all(), [
            'tutor_profile_id' => 'required|exists:tutor_profiles,id',
            'rating' => 'required|numeric|min:1|max:5',
            'comment' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }



        $user  = auth()->user();

        $studentProfile =  $user->studentProfile;

        $isLessonCompleted =  Lesson::where('student_profile_id',$studentProfile->id)->where('tutor_profile_id',$request->tutor_profile_id)->where('status','completed')->exists();

        if (!$isLessonCompleted) {
            return $this->error([], 'You can not give a review until your lesson is completed with the teacher.', 422);
        }

        // return $isLessonCompleted;
        $review = Review::create([
            'tutor_profile_id' => $request->tutor_profile_id,
            'student_profile_id' => $studentProfile->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return $this->success($review,'Review submitted successfully',200);
    }
}
