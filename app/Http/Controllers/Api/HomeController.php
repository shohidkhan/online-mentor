<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use App\Helpers\CountryHelper;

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


    public function getTutorsCountFromContries()
    {
        $tutorsCount = TutorProfile::select('country', DB::raw('COUNT(*) as total'))
            ->whereNotNull('country')
            ->groupBy('country')
            ->get();

        if ($tutorsCount->isEmpty()) {
            return $this->error([], 'No tutor data found for countries', 404);
        }

        // return $this->success($tutorsCount, 'Tutors count by country fetched successfully', 200);

        // Attach flag for each country
        // dd("https://flagcdn.com/w80/sa.png");
        $tutorsCount->transform(function ($item) {
            $item->flag = CountryHelper::getFlagUrl($item->country);
            return $item;
        });

        return $this->success($tutorsCount, 'Tutors count by country fetched successfully', 200);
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



    public function searchTutorsBySubject(Request $request)
    {
        $request->validate([
            'subject_name' => 'required|string',
        ]);

        $subjectName = $request->input('subject_name');

        $tutors = TutorProfile::whereHas('subjects', function ($query) use ($subjectName) {
            $query->where('name', 'LIKE', '%' . $subjectName . '%');
        })
        ->with([
            'subjects:id,name',
            'reviews:id,tutor_profile_id,rating,comment,created_at',
            'specialities:id,name',
        ])
        ->get();

        if ($tutors->isEmpty()) {
            return $this->error([], 'No tutors found for the given subject', 404);
        }


        $data = $tutors->map(function ($tutor) {
            return [
                'id' => $tutor->id,
                'name' => $tutor->first_name . ' ' . $tutor->last_name,
                'photo' => $tutor->photo_path,
                'about_me' => $tutor->about_me,
                'experience_range' => $tutor->experience_range,
                'lesson_price' => $tutor->lesson_price,
                'languages' => [
                    'native' => $tutor->native_languages,
                    'second' => $tutor->second_languages,
                ],
                'education_background' => $tutor->education_background,
                'certifications' => $tutor->certifications,
                'country' => $tutor->country,
                'subjects' => $tutor->subjects->pluck('name'),
                'specialities' => $tutor->specialities->pluck('name'),
                'reviews' => $tutor->reviews->map(function ($review) {
                    return [
                        'rating' => $review->rating,
                        'comment' => $review->comment,
                        'date' => $review->created_at->toDateString(),
                    ];
                }),
            ];
        });

        return $this->success($data, 'Tutors fetched successfully for the subject', 200);
    }


    public function filterTutorsBySubjectTag(Request $request)
    {
        $request->validate([
            'subject' => 'required|string'
        ]);

        $subjectName = strtolower($request->input('subject'));


        $query = TutorProfile::with([
            'subjects:id,name',
            'reviews:id,tutor_profile_id,rating,comment,created_at',
            'specialities:id,name',
        ]);

        if ($subjectName !== 'all') {
            $query->whereHas('subjects', function ($q) use ($subjectName) {
                $q->whereRaw('LOWER(name) = ?', [$subjectName]);
            });
        }

        $tutors = $query->get();

        if ($tutors->isEmpty()) {
            return $this->error([], 'No tutors found for the selected subject', 404);
        }

        $data = $tutors->map(function ($tutor) {
            return [
                'id' => $tutor->id,
                'name' => $tutor->first_name . ' ' . $tutor->last_name,
                'photo' => $tutor->photo_path,
                'about_me' => $tutor->about_me,
                'experience_range' => $tutor->experience_range,
                'lesson_price' => $tutor->lesson_price,
                'languages' => [
                    'native' => $tutor->native_languages,
                    'second' => $tutor->second_languages,
                ],
                'education_background' => $tutor->education_background,
                'certifications' => $tutor->certifications,
                'country' => $tutor->country,
                'subjects' => $tutor->subjects->pluck('name'),
                'specialities' => $tutor->specialities->pluck('name'),
                'reviews' => $tutor->reviews->map(function ($review) {
                    return [
                        'rating' => $review->rating,
                        'comment' => $review->comment,
                        'date' => $review->created_at->toDateString(),
                    ];
                }),
            ];
        });

        return $this->success($data, 'Tutors fetched successfully', 200);
    }

}
