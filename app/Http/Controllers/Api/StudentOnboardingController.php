<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Traits\ApiResponse;
use App\Models\User;
use App\Models\Subject;
use App\Models\StudentProfile;

class StudentOnboardingController extends Controller
{
    use ApiResponse;

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'user_id'                       => 'required|exists:users,id',
            'first_name'                    => 'required|string',
            'last_name'                     => 'required|string',
            'country'                       => 'required|string',
            'timezone'                      => 'required|string',
            'languages'                     => 'required|string',
            'subjects'                      => 'required|array',
            'custom_subject'                => 'nullable|string',
            'current_level'                 => 'required|string',
            'learning_goal'                 => 'required|string',
            'preferred_learning_style'      => 'required|string',
            'previous_learning_experience'  => 'required|string',
            'preferred_lesson_time'         => 'required|string',
            'lesson_frequency'              => 'required|string',
            'lesson_duration'               => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = auth()->user();
        // dd( $user);
        if($user->email_verified_at === null){
            return $this->error([],'Verify your email first to complete onboarding.',403);
        }
        else if ($user->role !== 'student') {
            return $this->error([], 'User is not authorized as a student.', 403);
        }



        DB::beginTransaction();

        try {

            // Create or update profile
            $profile = StudentProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'first_name'                   => $request->first_name,
                    'last_name'                    => $request->last_name,
                    'country'                      => $request->country,
                    'timezone'                     => $request->timezone,
                    'languages'                    => $request->languages,
                    'custom_subject'               => $request->custom_subject,
                    'current_level'                => $request->current_level,
                    'learning_goal'                => $request->learning_goal,
                    'preferred_learning_style'     => $request->preferred_learning_style,
                    'previous_learning_experience' => $request->previous_learning_experience,
                    'preferred_lesson_time'        => $request->preferred_lesson_time,
                    'lesson_frequency'             => $request->lesson_frequency,
                    'lesson_duration'              => $request->lesson_duration,
                ]
            );

            // Attach selected subjects
            $profile->subjects()->sync($request->subjects);

            // Mark as onboarded
            $user->is_onboarded = true;
            $user->save();

            DB::commit();

            $data = $profile->load('subjects');

            return $this->success($data, 'Student onboarding completed successfully.', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error(['exception' => $e->getMessage()], 'Something went wrong', 500);
        }
    }
}
