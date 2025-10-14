<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TutorCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\TutorProfile;
use App\Models\Availability;
use App\Models\AvailabilitySlot;
use App\Models\User;
use App\Models\Slot;
use App\Models\Day;
use App\Traits\ApiResponse;

class TutorOnboardingController extends Controller
{
    use ApiResponse;

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name'            => 'required|string',
            'last_name'             => 'required|string',
            'country'               => 'required|string',
            'timezone'              => 'required|string',
            'second_languages'      => 'nullable|string',
            'native_languages'      => 'required|string',
            'subjects'              => 'required|array',
            'experience_range'      => 'required|string',
            'education_background'  => 'nullable|string',
            'certifications'        => 'nullable|array',
            'certifications.*'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'about_me'              => 'nullable|string',
            'photo'                 => 'nullable|file|image|max:2048',
            'video'                 => 'nullable|file',
            'lesson_timezone'       => 'required|string',
            'lesson_price'          => 'required|numeric',
            // 'availability'          => 'required|array',
            // 'availability_slot'     => 'required|array',
        ]);



        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = auth()->user();

        // return $user;

        if($user->email_verified_at === null){
            return $this->error([],'Verify your email first to complete onboarding.',403);
        }
        if ($user->role !== 'tutor') {
            return $this->error([], 'User is not authorized as a tutor.', 403);
        }

        // // Validate availability_slot count as before
        // if (count($request->availability_slot) !== count($request->availability) * 2) {
        //     return $this->error([], 'Each availability must have both from and to slot IDs.', 422);
        // }

        // // Validate days and slots as before
        // $dayIds = array_unique($request->availability);
        // $days = Day::whereIn('id', $dayIds)->pluck('id')->toArray();
        // if (count($days) !== count($dayIds)) {
        //     return $this->error([], 'Invalid day IDs provided.', 422);
        // }

        // $slotIds = array_unique($request->availability_slot);
        // $slots = Slot::whereIn('id', $slotIds)->get()->keyBy('id');
        // if (count($slots) !== count($slotIds)) {
        //     return $this->error([], 'Invalid slot IDs provided.', 422);
        // }

        // for ($i = 0; $i < count($request->availability); $i++) {
        //     $fromSlotId = $request->availability_slot[$i * 2];
        //     $toSlotId = $request->availability_slot[$i * 2 + 1];
        //     if ($fromSlotId >= $toSlotId) {
        //         return $this->error([], "For availability index $i, 'to' slot must be after 'from' slot.", 422);
        //     }
        // }

        DB::beginTransaction();

        try {
            // DB::beginTransaction();

            $photoPath = $user->tutorProfile->photo_path ?? null;
            $videoPath = $user->tutorProfile->video_path ?? null;

            // Handle photo
            if ($request->hasFile('photo')) {
                $photoPath = uploadImage($request->file('photo'), 'tutor_photos');
            }

            // Handle video
            if ($request->hasFile('video')) {
                $videoPath = uploadImage($request->file('video'), 'tutor_videos');
            }

            // return $request->all();

            // Create or update tutor profile
            $profile = TutorProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'first_name'           => $request->first_name,
                    'last_name'            => $request->last_name,
                    'country'              => $request->country,
                    'timezone'             => $request->timezone,
                    'second_languages'     => $request->second_languages ?? null,
                    'native_languages'     => $request->native_languages,
                    'experience_range'     => $request->experience_range,
                    'education_background' => $request->education_background,
                    'about_me'             => $request->about_me,
                    'photo_path'           => $photoPath,
                    'video_path'           => $videoPath,
                    'lesson_timezone'      => $request->lesson_timezone,
                    'lesson_price'         => $request->lesson_price,
                ]
            );

            // ✅ Handle multiple certifications
            if ($request->hasFile('certifications')) {
                $certifications = $request->file('certifications');

                // Normalize single file → array
                if (!is_array($certifications)) {
                    $certifications = [$certifications];
                }

                foreach ($certifications as $cert) {
                    if ($cert && $cert->isValid()) {
                        $certPath = uploadImage($cert, 'tutor_certifications');

                        TutorCertificate::create([
                            'tutor_profile_id' => $profile->id,
                            'certificate_path' => $certPath,
                        ]);
                    }
                }
            }

            // Update avatar
            $user->update(['avatar' => $photoPath]);

            // Sync subjects
            $profile->subjects()->sync($request->subjects);

            // Mark onboarded
            $user->is_onboarded = true;
            $user->save();

            DB::commit();

            $data = $profile->load(['subjects','certificates']);
            return $this->success($data, 'Tutor onboarding completed successfully.', 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error(['exception' => $e->getMessage()], 'Something went wrong', 500);
        }

    }

}
