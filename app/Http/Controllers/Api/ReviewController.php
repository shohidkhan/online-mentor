<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Review;
use Carbon\Carbon;
use App\Traits\ApiResponse;

class ReviewController extends Controller
{
    use ApiResponse;

    public function tutorReviews(Request $request)
    {
        $tutor = auth()->user()->tutorProfile;

        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $query = $tutor->reviews()->with(['studentProfile.user', 'lesson']);

        // Filter by time
        if ($request->filled('filter')) {
            $filter = $request->filter;

            if ($filter == 'this_week') {
                $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } elseif ($filter == 'this_month') {
                $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
            } elseif ($filter == 'this_year') {
                $query->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()]);
            }
        }

        // Search by student name or comment
        if ($request->filled('search')) {
            $search = strtolower($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereHas('studentProfile.user', function ($userQ) use ($search) {
                    $userQ->whereRaw("LOWER(name) LIKE ?", ["%{$search}%"]);
                })->orWhereRaw("LOWER(comment) LIKE ?", ["%{$search}%"]);
            });
        }

        $reviews = $query->latest()->get();

        // Ratings breakdown
        $totalReviews = $tutor->reviews()->count();
        $avgRating = $tutor->reviews()->avg('rating');

        $ratingCounts = [
            '1_star' => $tutor->reviews()->where('rating', 1)->count(),
            '2_star' => $tutor->reviews()->where('rating', 2)->count(),
            '3_star' => $tutor->reviews()->where('rating', 3)->count(),
            '4_star' => $tutor->reviews()->where('rating', 4)->count(),
            '5_star' => $tutor->reviews()->where('rating', 5)->count(),
        ];

        $data = [
            'stats' => [
                'total_reviews' => $totalReviews,
                'average_rating' => round($avgRating, 1),
                'rating_breakdown' => $ratingCounts,
            ],
            'reviews' => $reviews->map(function ($review) {
                return [
                    'id' => $review->id,
                    'student_name' => optional($review->studentProfile->user)->name,
                    'comment' => $review->comment,
                    'rating' => $review->rating,
                    'lesson_date' => optional($review->lesson)->date,
                    'created_at' => $review->created_at->toDateTimeString(),
                ];
            }),
        ];

        return $this->success($data, 'Reviews fetched successfully', 200);
    }

}

