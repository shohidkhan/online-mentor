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

   public function updateSettings(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'tutor') {
            return $this->error([],'Unauthorized',403);
        }

        // Update user fields (except avatar, handled separately)
        $userFields = [
            'gender', 'date_of_birth',
            'lesson_reminder', 'payment_remider', 'message_alert'
        ];

        foreach ($userFields as $field) {
            if ($request->has($field)) {
                $user->$field = $request->$field;
            }
        }

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $user->avatar = uploadImage($request->file('avatar'), 'avatars');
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

        // File upload handling for tutor profile
        if ($request->hasFile('photo')) {
            $tutorProfile->photo_path = uploadImage($request->file('photo'), 'tutor_photos');
            $user->update(['avatar'=> $tutorProfile->photo_path]);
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

        // if ($request->has('languages')) {
        //     $tutorProfile->languages = is_array($request->languages)
        //         ? implode(',', $request->languages)
        //         : $request->languages;
        // }

        $tutorProfile->save();

        // Sync subject IDs directly
        if ($request->has('subjects') && is_array($request->subjects)) {
            $tutorProfile->subjects()->sync($request->subjects);
        }

        // Sync specializations
        if ($request->has('specializations') && is_array($request->specializations)) {
            $specialtyIds = [];
            foreach ($request->specializations as $name) {
                $trimmed = trim($name);
                if (!$trimmed) continue;

                $speciality = Speciality::firstOrCreate(['name' => $trimmed]);
                $specialtyIds[] = $speciality->id;
            }
            $tutorProfile->specialities()->sync($specialtyIds);
        }

        $data = [
            'user' => $user->only([
                'name', 'avatar', 'gender', 'date_of_birth','lesson_reminder', 'payment_remider', 'message_alert'
            ]),
            'profile' => $tutorProfile
        ];

        return $this->success($data,'Tutor settings updated successfully',200);
    }

}
