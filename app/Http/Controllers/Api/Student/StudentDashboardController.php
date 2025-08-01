<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    use ApiResponse;


    public function studentDashboardOverview(){
        $totalLessons = Lesson::where('student_profile_id',auth()->user()->studentProfile->id)->count();

        $tutors  = Lesson::where('student_profile_id',auth()->user()->studentProfile->id)->pluck('tutor_profile_id')->unique()->toArray();


        //total duration
        $totalDuration = Lesson::where('student_profile_id',auth()->user()->studentProfile->id)->sum('duration');

       $totalDuration = $totalDuration / 60;


        //upcoming lessons
        $currentTime = Carbon::now()->format('H:i:s');
        $currentDate = Carbon::now()->toDateString();

        $upcomingLessons = Lesson::where('student_profile_id', auth()->user()->studentProfile->id)
                                    ->where(function ($query) use ($currentDate, $currentTime) {
                                        $query->where('date', '>', $currentDate)
                                            ->orWhere(function ($q) use ($currentDate, $currentTime) {
                                                $q->where('date', $currentDate)
                                                    ->where('start_time', '>', $currentTime);
                                            });
                                    })
                                    ->get();
        // previous lessons
        $previousLessons = Lesson::where('student_profile_id', auth()->user()->studentProfile->id)
                                    ->where(function ($query) use ($currentDate, $currentTime) {
                                        $query->where('date', '<', $currentDate)
                                            ->orWhere(function ($q) use ($currentDate, $currentTime) {
                                                $q->where('date', $currentDate)
                                                    ->where('start_time', '<', $currentTime);
                                            });
                                    })
                                    ->get();

        $data = [
            'totalLessons' => $totalLessons,
            'totalDuration' => $totalDuration,
            'tutors' => count($tutors),
            'upcomingLessons' => $upcomingLessons,
            'previousLessons' => $previousLessons,
        ];
        return $this->success($data, 'Dashboard overview fetched successfully', 200);

    }
}
