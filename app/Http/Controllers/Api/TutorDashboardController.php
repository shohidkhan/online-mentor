<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use App\Models\Lesson;
use App\Models\Earning;
use App\Models\Review;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\Day;
use App\Models\Slot;
use App\Models\Availability;
use App\Models\TutorSpecialDay;
use Illuminate\Support\Facades\Auth;


class TutorDashboardController extends Controller
{
    use ApiResponse;
    
    public function monthlyStatistics(Request $request)
    {
        $user = auth()->user();
        $tutorProfile = $user->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $activeStudentsCount = Lesson::where('tutor_profile_id', $tutorProfile->id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->distinct('student_profile_id')
            ->count('student_profile_id');

        $lessonsThisMonth = Lesson::where('tutor_profile_id', $tutorProfile->id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->count();

        $monthlyEarnings = Earning::where('tutor_profile_id', $tutorProfile->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');


        $averageRatings = Review::where('tutor_profile_id', $tutorProfile->id)
            ->avg('rating');

        $data = [
            'active_students_count' => $activeStudentsCount,
            'lessons_this_month' => $lessonsThisMonth,
            'monthly_earnings' => round($monthlyEarnings, 2),
            'average_ratings' => round($averageRatings ?? 0, 2),
        ];

        return $this->success($data, 'Monthly statistics retrieved successfully', 200);
    }


    public function todayLessons(Request $request)
    {
        $user = auth()->user();
        $tutorProfile = $user->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $today = Carbon::today();

        $todaysLessons = Lesson::with(['studentProfile.user', 'subject'])
            ->where('tutor_profile_id', $tutorProfile->id)
            ->whereDate('date', $today)
            ->orderBy('start_time')
            ->paginate(3);

        $data = $todaysLessons->map(function ($lesson) {
            return [
                'id' => $lesson->id,
                'subject' => $lesson->subject->name ?? '',
                'student_name' => $lesson->studentProfile->user->name ?? '',
                'date' => $lesson->date,
                'start_time' => $lesson->start_time,
                'end_time' => $lesson->end_time,
                'meeting_url' => $lesson->meeting_url,
                'status' => $lesson->status,
                'type' => $lesson->type,
            ];
        });

        return $this->success($data, "Today's Lessons Retrieved Successfully", 200);
    }


    public function weeklyOverview(Request $request)
    {
        $user = auth()->user();
        $tutorProfile = $user->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $startOfWeek = Carbon::now()->startOfWeek(); // Monday
        $endOfWeek = Carbon::now()->endOfWeek();     // Sunday

        $weeklyLessons = Lesson::where('tutor_profile_id', $tutorProfile->id)
            ->whereBetween('date', [$startOfWeek, $endOfWeek])
            ->where('status', 'completed')
            ->get();

        $totalLessonsCompleted = $weeklyLessons->count();

        $totalHoursTaught = $weeklyLessons->reduce(function ($carry, $lesson) {
            $start = Carbon::parse($lesson->start_time);
            $end = Carbon::parse($lesson->end_time);
            return $carry + $start->diffInMinutes($end) / 60; // convert to hours
        }, 0);

        $totalEarnings = $weeklyLessons->sum('earning_amount'); // Make sure your `lessons` table has `earning_amount`

        $data = [
            'total_lessons_completed' => $totalLessonsCompleted,
            'total_hours_taught' => round($totalHoursTaught, 2),
            'total_earnings' => round($totalEarnings, 2),
        ];

        return $this->success($data, 'Weekly overview retrieved successfully', 200);
    }

    public function myClasses(Request $request)
    {
        $user = auth()->user();
        $tutorProfile = $user->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $today = Carbon::today();

        // Today's lessons
        $todaysLessons = Lesson::with(['studentProfile.user', 'subject'])
            ->where('tutor_profile_id', $tutorProfile->id)
            ->whereDate('date', $today)
            ->orderBy('start_time')
            ->get();

        // Upcoming lessons 
        $upcomingLessons = Lesson::with(['studentProfile.user', 'subject'])
            ->where('tutor_profile_id', $tutorProfile->id)
            ->whereDate('date', '>', $today)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        // Calendar Schedule
        $calendarLessonsRaw = Lesson::with(['studentProfile.user', 'subject'])
            ->where('tutor_profile_id', $tutorProfile->id)
            ->orderBy('date')
            ->get();

        // Special days
        $specialDays = $tutorProfile->specialDays()->pluck('type', 'date')->toArray();

        // Availabilities mapped by date
        $availabilities = $tutorProfile->availabilities()->pluck('availability_type', 'date')->toArray();

        $calendarLessons = $calendarLessonsRaw->groupBy('date')->map(function ($lessons, $date) use ($specialDays, $availabilities) {
            if (isset($specialDays[$date])) {
                $dayStatus = $specialDays[$date];
            } elseif (isset($availabilities[$date])) {
                $dayStatus = $availabilities[$date]; // available, blackout, vacation, etc.
            } else {
                $dayStatus = 'unavailable';
            }

            return [
                'day_status' => $dayStatus,
                'lessons' => $lessons->map(function ($lesson) {
                    return [
                        'id' => $lesson->id,
                        'subject' => $lesson->subject->name ?? '',
                        'student_name' => $lesson->studentProfile->user->name ?? '',
                        'date' => $lesson->date,
                        'start_time' => $lesson->start_time,
                        'end_time' => $lesson->end_time,
                        'meeting_url' => $lesson->meeting_url,
                        'status' => $lesson->status,
                        'type' => $lesson->type,
                    ];
                })
            ];
        });

        $data = [
            'today_lessons' => $todaysLessons->map(function ($lesson) {
                return [
                    'id' => $lesson->id,
                    'subject' => $lesson->subject->name ?? '',
                    'student_name' => $lesson->studentProfile->user->name ?? '',
                    'date' => $lesson->date,
                    'start_time' => $lesson->start_time,
                    'end_time' => $lesson->end_time,
                    'meeting_url' => $lesson->meeting_url,
                    'status' => $lesson->status,
                    'type' => $lesson->type,
                ];
            }),
            'upcoming_lessons' => $upcomingLessons->map(function ($lesson) {
                return [
                    'id' => $lesson->id,
                    'subject' => $lesson->subject->name ?? '',
                    'student_name' => $lesson->studentProfile->user->name ?? '',
                    'date' => $lesson->date,
                    'start_time' => $lesson->start_time,
                    'end_time' => $lesson->end_time,
                    'meeting_url' => $lesson->meeting_url,
                    'status' => $lesson->status,
                    'type' => $lesson->type,
                ];
            }),
            'calendar_schedule' => $calendarLessons,
        ];

        return $this->success($data, "Lessons Retrieved Successfully", 200);
    }

    public function calendarDays(Request $request)
    {
        $user = auth()->user();
        $tutorProfile = $user->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $period = CarbonPeriod::create($startDate, $endDate);

        // Fetch availabilities for this tutor within the month
        $availabilities = $tutorProfile->availabilities()
            ->with(['slots.fromSlot', 'slots.toSlot'])
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get()
            ->keyBy('date'); // Use date string as key

        $calendar = [];

        foreach ($period as $date) {
            $formattedDate = $date->toDateString();
            $dayName = strtolower($date->format('l'));
            $status = 'unavailable';
            $slots = [];

            if (isset($availabilities[$formattedDate])) {
                $availability = $availabilities[$formattedDate];
                $status = $availability->availability_type;

                foreach ($availability->slots as $slot) {
                    $slots[] = [
                        'from' => optional($slot->fromSlot)->time,
                        'to'   => optional($slot->toSlot)->time,
                    ];
                }
            }

            $calendar[] = [
                'date' => $formattedDate,
                'day' => $dayName,
                'status' => $status,
                'slots' => $slots,
            ];
        }

        $data = [
            'month' => $month,
            'year' => $year,
            'days' => $calendar,
        ];

        return $this->success($data, "Calendar retrieved successfully", 200);
    }

}

