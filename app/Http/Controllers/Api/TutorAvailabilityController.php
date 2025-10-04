<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\AvailabilitySlot;
use App\Models\Day;
use App\Models\Slot;
use App\Models\TutorSpecialDay;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TutorAvailabilityController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $tutor = auth()->user()->tutorProfile;

        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $availability = $tutor->availabilities()->with(['day', 'slots.fromSlot', 'slots.toSlot','specialDays'])->get();

        return $this->success($availability, 'Availability fetched');
    }

    public function storeSlots(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'day_id'         => 'required|exists:days,id',
            'from_slot_id'   => 'required|exists:slots,id',
            'to_slot_id'     => 'required|exists:slots,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation failed', 422);
        }

        $tutor = auth()->user()->tutorProfile;
        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        if ($request->from_slot_id >= $request->to_slot_id) {
            return $this->error([], 'Invalid time range: from_slot must be before to_slot', 422);
        }

        // Prevent overlap on same day and tutor
        $existing = AvailabilitySlot::whereHas('availability', function ($q) use ($tutor, $request) {
                $q->where('tutor_profile_id', $tutor->id)
                  ->where('day_id', $request->day_id);
            })
            ->where(function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->where('from_slot_id', '<', $request->to_slot_id)
                      ->where('to_slot_id', '>', $request->from_slot_id);
                });
            })
            ->exists();

        if ($existing) {
            return $this->error([], 'Time slot overlaps with existing availability', 409);
        }

        DB::beginTransaction();

        try {
            $availability = Availability::firstOrCreate([
                'tutor_profile_id' => $tutor->id,
                'day_id' => $request->day_id
            ]);

            $availability->slots()->create([
                'from_slot_id' => $request->from_slot_id,
                'to_slot_id'   => $request->to_slot_id,
            ]);

            DB::commit();

            return $this->success([], 'Availability slot added successfully');
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error(['error' => $e->getMessage()], 'Failed to save slot', 500);
        }
    }


    public function deleteSlot($id)
    {
        $tutor = auth()->user()->tutorProfile;
        $slot = AvailabilitySlot::where('id', $id)
            ->whereHas('availability', function ($q) use ($tutor) {
                $q->where('tutor_profile_id', $tutor->id);
            })->first();

        if (!$slot) {
            return $this->error([], 'Slot not found', 404);
        }

        $slot->delete();

        return $this->success([], 'Slot deleted successfully');
    }

    public function listSpecialDays()
    {
        $tutor = auth()->user()->tutorProfile;
        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $days = TutorSpecialDay::where('tutor_profile_id', $tutor->id)
                    ->orderBy('date', 'asc')
                    ->get();

        return $this->success($days, 'Special days fetched');
    }

    public function storeOrUpdateSpecialDay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'   => 'nullable|exists:tutor_special_days,id',
            'date' => 'required|date|after_or_equal:today',
            'type' => 'required|in:vacation,out_of_town,blackout',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation failed', 422);
        }

        $tutor = auth()->user()->tutorProfile;

        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $targetDate = Carbon::parse($request->date)->format('Y-m-d');

        // Check conflict with normal availability
        $dayOfWeek = strtolower(Carbon::parse($targetDate)->format('l'));
        $dayId = Day::where('name', $dayOfWeek)->value('id');

        // $isAvailable = Availability::where('tutor_profile_id', $tutor->id)
        //     ->where('day_id', $dayId)
        //     ->exists();

        // if ($isAvailable) {
        //     return $this->error([], "This date conflicts with your regular availability (Day: $dayOfWeek). Please remove it first.", 409);
        // }

        // Prevent duplicate special days on the same date for the same tutor
        $conflict = TutorSpecialDay::where('tutor_profile_id', $tutor->id)
            ->where('date', $targetDate)
            ->when($request->id, function ($q) use ($request) {
                $q->where('id', '!=', $request->id);
            })
            ->exists();

        if ($conflict) {
            return $this->error([], "A special day for this date already exists. You cannot add multiple types on the same day.", 409);
        }

        $specialDay = TutorSpecialDay::updateOrCreate(
            [
                'id' => $request->id,
            ],
            [
                'tutor_profile_id' => $tutor->id,
                'date' => $targetDate,
                'type' => $request->type,
                'note' => $request->note,
            ]
        );


        return $this->success($specialDay, $request->id ? 'Special day updated' : 'Special day added');
    }

    public function deleteSpecialDay($id)
    {
        $tutor = auth()->user()->tutorProfile;

        $special = TutorSpecialDay::where('id', $id)
            ->where('tutor_profile_id', $tutor->id)
            ->first();

        if (!$special) {
            return $this->error([], 'Special day not found', 404);
        }

        $special->delete();

        return $this->success([], 'Special day deleted successfully');
    }


    public function days()
    {
        $days = Day::all();

        if(!$days){
            return $this->error([],'Days Not found',404);
        }

        return $this->success($days,'Days fetched successfully',200);
    }

    public function slots()
    {
        $slots = Slot::all();

        if(!$slots){
            return $this->error([],'Slots not found',404);
        }

        return $this->success($slots,'Slots fetched successfully',200);
    }
}
