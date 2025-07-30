<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Traits\ApiResponse;

class HomeController extends Controller
{
    use ApiResponse;

    public function getSubjects()
    {
        $subjects = Subject::select('id', 'name', 'image')->get();

        if ($subjects->isEmpty()) {
            return $this->error([], 'No subjects found', 404);
        }

        return $this->success($subjects, 'Subjects fetched successfully', 200);
    }



    public function getTutors()
    {
        $tutors = TutorProfile::with(['subjects:id,name'])
            ->select('id', 'first_name', 'last_name', 'photo_path')
            ->get()
            ->map(function ($tutor) {
                return [
                    'id'   => $tutor->id,
                    'name' => $tutor->first_name . ' ' . $tutor->last_name,
                    'photo' => $tutor->photo_path,
                    'subjects' => $tutor->subjects->pluck('name'),
                ];
            });

        if ($tutors->isEmpty()) {
            return $this->error([], 'No tutors found', 404);
        }

        return $this->success($tutors, 'Tutors fetched successfully', 200);
    }


    public function viewTutor($id)
    {
        $tutor = TutorProfile::with([
            'subjects:id,name',
            'reviews' => function ($query) {
                $query->select('id', 'tutor_profile_id', 'rating', 'comment', 'created_at')
                    ->latest();
            }
        ])->find($id);

        if (!$tutor) {
            return $this->error([], 'Tutor not found', 404);
        }

        $data = [
            'name' => $tutor->first_name . ' ' . $tutor->last_name,
            'photo' => $tutor->photo_path,
            'subjects' => $tutor->subjects->pluck('name'),
            'about_me' => $tutor->about_me,
            'experience_range' => $tutor->experience_range,
            'lesson_price' => $tutor->lesson_price,
            'languages' => $tutor->languages,
            'education_background' => $tutor->education_background,
            'certifications' => $tutor->certifications,
            'country' => $tutor->country,
            'reviews' => $tutor->reviews->map(function ($review) {
                return [
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'date' => $review->created_at->toDateString(),
                ];
            }),
        ];

        return $this->success($data, 'Tutor profile fetched successfully', 200);
    }



}
