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
            'specialties' => 'required|array',
            'specialties.*' => 'string|max:255'
        ]);

        if($validator->fails()){
            return $this->error($validator->errors(), 'Validation errors', 422);
        }

        $tutorProfile = $request->user()->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([],'Tutor profile not found.',404);
        }

        $specialtyIds = [];

        foreach ($request->specialties as $specialtyName) {
            $name = trim($specialtyName);
            if (!$name) continue;

            // Create or get existing specialty
            $specialty = Speciality::firstOrCreate(['name' => $name]);
            $specialtyIds[] = $specialty->id;
        }

        // Sync specialties
        $tutorProfile->specialties()->sync($specialtyIds);

        return response()->json([
            'status' => true,
            'message' => 'Specialties updated successfully.',
            'data' => $tutorProfile->specialties()->pluck('name')
        ]);
    }
}
