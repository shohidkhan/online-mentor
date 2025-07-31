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


    public function studentSettingsUpdate($id){

        $student = User::with('studentProfile')->find($id);

        $validator =  Validator::make(request()->all(), [
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'name' => 'nullable|string',
            'email' => 'nullable|email|unique:users,email,'.$student->id,
            'country' => 'nullable|string',
            'phone' => 'nullable|numeric',
            'bio' =>  'nullable|string',
            'timezone' => 'nullable|string',
        ]);
    }
}
