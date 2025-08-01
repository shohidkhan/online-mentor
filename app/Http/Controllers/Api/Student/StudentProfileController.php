<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentProfileController extends Controller
{
    use ApiResponse;


    public function studentSettingsUpdate(Request $request){

        $user =auth()->user();

        $validator =  Validator::make(request()->all(), [
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'name' => 'nullable|string',
            'email' => 'nullable|email|unique:users,email,'.$user->id,
            'country' => 'nullable|string',
            'phone' => 'nullable|numeric',
            'bio' =>  'nullable|string',
            'timezone' => 'nullable|string',
            'subjects' => 'nullable|array',
            'learning_goal' => 'nullable|string',
            'current_level' => 'nullable|string',
            'message_alert' => 'nullable|boolean',
            'lesson_reminder' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }


        $user->name =  $request->name;
        $user->email =  $request->email;
        $user->message_alert =  $request->message_alert;
        $user->lesson_reminder =  $request->lesson_reminder;

        $user->save();


        $user->studentProfile->first_name = $request->first_name;
        $user->studentProfile->last_name = $request->last_name;
        $user->studentProfile->country = $request->country;
        $user->studentProfile->phone = $request->phone;
        $user->studentProfile->bio = $request->bio;
        $user->studentProfile->timezone = $request->timezone;
        $user->studentProfile->learning_goal = $request->learning_goal;
        $user->studentProfile->current_level = $request->current_level;


        $user->studentProfile->save();
        $user->studentProfile->subjects()->sync($request->subjects);


        return $this->success($user->studentProfile,'Profile updated successfully',200);

    }
}
