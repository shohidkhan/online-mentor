<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TutorProfile;
use App\Traits\ApiResponse;

class TutorController extends Controller
{
    use ApiResponse;

    public function findTutors(Request $request)
    {
        $query = TutorProfile::with(['subjects', 'reviews', 'lessons', 'availabilities.day', 'specialities']);


        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw("LOWER(CONCAT(first_name, ' ', last_name)) LIKE ?", ["%{$search}%"])
                  ->orWhereHas('subjects', function ($subQ) use ($search) {
                      $subQ->whereRaw("LOWER(name) LIKE ?", ["%{$search}%"]);
                  });
            });
        }

        if ($request->filled('subject_id') && is_numeric($request->subject_id)) {
            $query->whereHas('subjects', function ($q) use ($request) {
                $q->where('subjects.id', $request->subject_id);
            });
        }



        if ($request->filled('price_sort')) {
            $query->orderBy('lesson_price', $request->price_sort == 'asc' ? 'asc' : 'desc');
        }

        $tutors = $query->get();

        $results = $tutors->map(function ($tutor) {
            $today = now()->format('l'); // e.g., 'Tuesday'

            $availableToday = $tutor->availabilities->contains(function ($availability) use ($today) {
                return optional($availability->day)->name === $today;
            });

            $reviewCount = $tutor->reviews->count();
            $averageRating = $reviewCount > 0 ? round($tutor->reviews->avg('rating'), 1) : null;

            return [
                'id' => $tutor->id,
                'name' => $tutor->first_name . ' ' . $tutor->last_name,
                'photo' => $tutor->photo_path,
                'subjects' => $tutor->subjects->pluck('name'),
                'lesson_price' => $tutor->lesson_price,
                'review_count' => $reviewCount,
                'average_rating' => $averageRating,
                'total_lessons' => $tutor->lessons->count(),
                'country' => $tutor->country,
                'languages' => $tutor->languages,
                'experience_range' => $tutor->experience_range,
                'availability_today' => $availableToday,
                'specialities' => $tutor->specialities->pluck('name'),
            ];
        });


        return $this->success($results, 'Tutors fetched successfully',200);
    }
}
