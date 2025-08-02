<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TutorSpecialDay;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Traits\ApiResponse;


class TutorSpecialDayController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $tutorProfile = auth()->user()->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found.', 404);
        }

        $specialDays = TutorSpecialDay::where('tutor_profile_id', $tutorProfile->id)
                        ->orderBy('date', 'asc')
                        ->get();

        return $this->success($specialDays, 'Special days fetched successfully.');
    }

    public function storeOrUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'   => 'nullable|exists:tutor_special_days,id',
            'date' => 'required|date',
            'type' => 'required|in:blackout,vacation,out_of_town',
            'note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation failed.', 422);
        }

        $tutorProfile = auth()->user()->tutorProfile;

        if (!$tutorProfile) {
            return $this->error([], 'Tutor profile not found.', 404);
        }

        $specialDay = TutorSpecialDay::updateOrCreate(
            ['id' => $request->id],
            [
                'tutor_profile_id' => $tutorProfile->id,
                'date' => Carbon::parse($request->date)->toDateString(),
                'type' => $request->type,
                'note' => $request->note,
            ]
        );

        return $this->success($specialDay, $request->id ? 'Special day updated.' : 'Special day created.');
    }

    public function destroy($id)
    {
        $tutorProfile = auth()->user()->tutorProfile;

        $specialDay = TutorSpecialDay::where('id', $id)
            ->where('tutor_profile_id', $tutorProfile->id)
            ->first();

        if (!$specialDay) {
            return $this->error([], 'Special day not found.', 404);
        }

        $specialDay->delete();

        return $this->success([], 'Special day deleted successfully.');
    }

}
