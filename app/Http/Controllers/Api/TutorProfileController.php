<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\Speciality;
use App\Traits\ApiResponse;

class TutorProfileController extends Controller
{
    use ApiResponse;

    public function updateSpecialties(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'specialities' => 'required|array',
            'specialities.*' => 'string|max:255'
        ]);

        if($validator->fails()){
            return $this->error($validator->errors(), 'Validation errors', 422);
        }

        $tutorProfile = $request->user()->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([],'Tutor profile not found.',404);
        }

        $specialtyIds = [];

        foreach ($request->specialities as $specialtyName) {
            $name = trim($specialtyName);
            if (!$name) continue;

            // Create or get existing specialty
            $specialty = Speciality::firstOrCreate(['name' => $name]);
            $specialtyIds[] = $specialty->id;
        }

        // Sync specialities
        $tutorProfile->specialities()->sync($specialtyIds);

        return response()->json([
            'status' => true,
            'message' => 'Specialties updated successfully.',
            'data' => $tutorProfile->specialities()->pluck('name')
        ]);
    }

    public function updateSettings(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'tutor') {
            return $this->error([],'Unauthorized',403);
        }

        // Update user fields
        $userFields = [
            'gender', 'date_of_birth', 'avatar',
            'lesson_reminder', 'payment_remider', 'message_alert'
        ];

        foreach ($userFields as $field) {
            if ($request->has($field)) {
                $user->$field = $request->$field;
            }
        }

        // Full name handling
        if ($request->has('full_name')) {
            $user->name = $request->full_name;
            $parts = explode(' ', $request->full_name, 2);
            $firstName = $parts[0];
            $lastName = $parts[1] ?? '';
        } else {
            $firstName = $request->get('first_name', $user->tutorProfile->first_name);
            $lastName = $request->get('last_name', $user->tutorProfile->last_name);
        }

        $user->save();

        $tutorProfile = $user->tutorProfile;

        // File upload handling
        if ($request->hasFile('photo')) {
            $tutorProfile->photo_path = uploadImage($request->file('photo'), 'tutor_photos');
        }
        if ($request->hasFile('video')) {
            $tutorProfile->video_path = uploadImage($request->file('video'), 'tutor_videos');
        }
        if ($request->hasFile('certifications')) {
            $tutorProfile->certifications = uploadImage($request->file('certifications'), 'tutor_certifications');
        }

        // Update tutor fields
        $tutorProfile->first_name = $firstName;
        $tutorProfile->last_name = $lastName;

        $tutorFields = [
            'country', 'city', 'bio',
            'education_background', 'about_me', 'timezone',
            'lesson_timezone', 'lesson_price', 'experience_range'
        ];

        foreach ($tutorFields as $field) {
            if ($request->has($field)) {
                $tutorProfile->$field = $request->$field;
            }
        }

        if ($request->has('languages')) {
            $tutorProfile->languages = is_array($request->languages)
                ? implode(',', $request->languages)
                : $request->languages;
        }

        $tutorProfile->save();

        // Sync subject IDs directly
        if ($request->has('subjects') && is_array($request->subjects)) {
            $tutorProfile->subjects()->sync($request->subjects);
        }

        // ✅ Sync specialities using names (strings)
        if ($request->has('specializations') && is_array($request->specializations)) {
            $specialtyIds = [];
            foreach ($request->specializations as $name) {
                $trimmed = trim($name);
                if (!$trimmed) continue;

                $speciality = \App\Models\Speciality::firstOrCreate(['name' => $trimmed]);
                $specialtyIds[] = $speciality->id;
            }
            $tutorProfile->specialities()->sync($specialtyIds);
        }

        return response()->json([
            'message' => 'Tutor settings updated successfully.',
            'data' => [
                'user' => $user->only([
                    'name', 'avatar', 'gender', 'date_of_birth',
                    'lesson_reminder', 'payment_remider', 'message_alert'
                ]),
                'profile' => $tutorProfile
            ]
        ]);
    }
   
}
