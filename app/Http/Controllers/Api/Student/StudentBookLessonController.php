<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentBookLessonController extends Controller
{
    use ApiResponse;


    public function bookLesson(Request $request){
        $validator =  Validator::make($request->all(), [
            'tutor_profile_id' => 'required|exists:tutor_profiles,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'required|in:regular,trial',
            'date' => 'required|date',
            'price' => 'required|numeric',
            'start_time' => 'required',
            'end_time' => 'required',
            'meeting_url' => 'required',
            'google_event_id' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user  = auth()->user();

        $studentProfile =  $user->studentProfile;
        //calculate duration
        $duration = strtotime($request->end_time) - strtotime($request->start_time);
        $duration = $duration / 60;

        // return $duration;


        $isLessonExists =  Lesson::where('student_profile_id',$studentProfile->id)->where('tutor_profile_id',$request->tutor_profile_id)->where('date',$request->date)->where('start_time',$request->start_time)->first();

        // return $isLessonExists;

        if($isLessonExists){
            return $this->error(null,'You already have a lesson on this date',422);
        }

        $isTutorsAvailable =  Lesson::where('tutor_profile_id',$request->tutor_profile_id)->where('date',$request->date)->where('start_time',$request->start_time)->exists();


        if($isTutorsAvailable){
            return $this->error(null,'Tutor is not available on this date',422);
        }



        $lesson= Lesson::create([
            'tutor_profile_id' => $request->tutor_profile_id,
            'student_profile_id' => $studentProfile->id,
            'subject_id' => $request->subject_id,
            'type' => $request->type,
            'date' => $request->date,
            'price' => $request->price,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'duration' => $duration,
            'meeting_url' => $request->meeting_url,
            'google_event_id' => $request->google_event_id,
            'status' => 'pending',
        ]);


        $lesson->load('tutorProfile','studentProfile','subject');


        return $this->success($lesson, 'Lesson Booked Successfully',200);
    }



    public function rescheduleLesson(Request $request,$id){
        // return "ok";

        $validator =  Validator::make($request->all(), [
            'date' => 'nullable|date',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
        ]);

        if($validator->fails()){
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }
        $lesson = Lesson::find($id);
        // dd($request->all());
        // return $lesson;
        if(!$lesson){
            return $this->error(null,'Lesson not found',404);
        }

        if($lesson->status == 'completed' || $lesson->status == 'cancel'){
            return $this->error(null,'You can not reschedule this lesson',422);
        }
        $lesson->update([
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time
        ]);
        return $this->success($lesson, 'Lesson Rescheduled Successfully',200);
    }
}
