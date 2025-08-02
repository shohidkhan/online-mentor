<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Earning;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\StudentProfile;

class EarningController extends Controller
{
    use ApiResponse;

    public function tutorEarningsSummary(Request $request)
    {
        $user = auth()->user();

        if (!$user->tutorProfile) {
            return $this->error([],'Tutor profile not found.',404);
        }

        $tutorId = $user->tutorProfile->id;

        $thisMonthTotal = Earning::where('tutor_profile_id', $tutorId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('amount');

        $totalEarned = Earning::where('tutor_profile_id', $tutorId)
            ->sum('amount');

        $totalPending = Earning::where('tutor_profile_id', $tutorId)
            ->where('status', 'pending')
            ->sum('amount');

        $availableBalance = Earning::where('tutor_profile_id', $tutorId)
            ->where('status', 'available')
            ->sum('amount');

        $data = [
            'this_month_total' => round($thisMonthTotal, 2),
            'total_earned' => round($totalEarned, 2),
            'total_pending' => round($totalPending, 2),
            'available_balance' => round($availableBalance, 2),
        ];

        return $this->success($data,'Earning summary fetched successfully',200);
    }

    public function monthlyEarningOverview(Request $request)
    {
        $user = auth()->user();

        if (!$user->tutorProfile) {
            return $this->error([],'Tutor profile not found.',404);
        }

        $tutorId = $user->tutorProfile->id;

        $lessons = Lesson::select(
                DB::raw('MONTH(date) as month'),
                DB::raw('YEAR(date) as year'),
                DB::raw('COUNT(*) as lesson_count'),
                DB::raw('SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)/60) as total_hours')
            )
            ->where('tutor_profile_id', $tutorId)
            ->whereYear('date', now()->year)
            ->groupBy('year', 'month')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(3);

        $overview = $lessons->map(function ($item) use ($tutorId) {
            $totalEarnings = Earning::whereHas('lesson', function ($query) use ($item, $tutorId) {
                $query->where('tutor_profile_id', $tutorId)
                      ->whereYear('date', $item->year)
                      ->whereMonth('date', $item->month);
            })->sum('amount');

            return [
                'month' => Carbon::createFromDate($item->year, $item->month, 1)->format('F Y'),
                'lesson_count' => (int) $item->lesson_count,
                'total_hours' => round($item->total_hours, 2),
                'total_earnings' => round($totalEarnings, 2),
            ];
        });

        $data = [
            'data' => $overview,
            'current_page' => $lessons->currentPage(),
            'last_page' => $lessons->lastPage(),
            'total' => $lessons->total(),
        ];

        return $this->success($data,'Monthly earning overview fetched successfully',200);
    }


    public function tutorPerformanceOverview(Request $request)
    {
        $user = auth()->user();

        if (!$user->tutorProfile) {
            return $this->error([], 'Tutor profile not found.', 404);
        }

        $tutorId = $user->tutorProfile->id;

        // Total & completed lessons
        $totalLessons = Lesson::where('tutor_profile_id', $tutorId)->count();
        $completedLessons = Lesson::where('tutor_profile_id', $tutorId)
                                  ->where('status', 'completed')
                                  ->count();

        $lessonCompletionRate = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100, 2)
            : 0;

        // Student retention (students with more than 1 lesson)
        $studentLessonCounts = Lesson::where('tutor_profile_id', $tutorId)
            ->select('student_profile_id', DB::raw('COUNT(*) as lesson_count'))
            ->groupBy('student_profile_id')
            ->get();

        $retainedStudents = $studentLessonCounts->where('lesson_count', '>', 1)->count();
        $totalUniqueStudents = $studentLessonCounts->count();

        $studentRetentionRate = $totalUniqueStudents > 0
            ? round(($retainedStudents / $totalUniqueStudents) * 100, 2)
            : 0;


        // Average rating from reviews
        $averageRating = Review::where('tutor_profile_id', $tutorId)->avg('rating');
        $averageRating = round($averageRating, 2);

        $data = [
            'lesson_completion_rate' => $lessonCompletionRate, 
            'student_retention_rate' => $studentRetentionRate, 
            'average_rating' => $averageRating,
        ];

        return $this->success($data, 'Tutor performance overview fetched successfully.', 200);
    }




    public function earningHistory(Request $request)
    {
        $user = auth()->user();

        if (!$user->tutorProfile) {
            return $this->error([], 'Tutor profile not found.', 404);
        }

        $tutorId = $user->tutorProfile->id;

        $query = Lesson::with(['earning', 'studentProfile.user'])
            ->where('tutor_profile_id', $tutorId)
            ->where('status', 'completed');

        // Filter by time range
        $filter = $request->query('filter');

        if ($filter === 'this_week') {
            $query->whereBetween('date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        } elseif ($filter === 'this_month') {
            $query->whereBetween('date', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
        } elseif ($filter === 'this_year') {
            $query->whereYear('date', Carbon::now()->year);
        }

        $lessons = $query->orderBy('date', 'desc')->paginate(10);

        $data = $lessons->map(function ($lesson) {
            $start = Carbon::parse($lesson->start_time);
            $end = Carbon::parse($lesson->end_time);
            $duration = $start->diffInMinutes($end) / 60;

            return [
                'date' => Carbon::parse($lesson->date)->toDateString(),
                'student_name' => $lesson->studentProfile?->user?->name ?? 'N/A',
                'hour' => number_format($duration, 2),
                'amount' => $lesson->earning?->amount ?? 0,
            ];
        });
        
        $data = [
            'data' => $data,
            'pagination' => [
                'current_page' => $lessons->currentPage(),
                'last_page' => $lessons->lastPage(),
                'total' => $lessons->total(),
            ]
        ];
        return $this->success($data, 'Earning history fetched successfully.',200);
    }


}
