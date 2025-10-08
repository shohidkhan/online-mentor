<?php

namespace App\Http\Controllers\Api\Tutor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Slot;
use App\Models\Availability;
use App\Models\AvailabilitySlot;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Validator;

class AvailabilityController extends Controller
{
    use ApiResponse;

    // Fetch all slots
    public function slots()
    {
        $slots = Slot::all();

        if (!$slots->count()) {
            return $this->error([], 'Slots not found', 404);
        }

        return $this->success($slots, 'Slots fetched successfully', 200);
    }

    public function getAllAvailability(Request $request)
    {
        $tutor = auth()->user()->tutorProfile;

        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }

        $availabilities = Availability::with('slots.fromSlot', 'slots.toSlot')
            ->where('tutor_profile_id', $tutor->id)
            ->get();

        if ($availabilities->isEmpty()) {
            return $this->error([], 'No availability records found', 404);
        }

        return $this->success($availabilities, 'All availability records fetched successfully', 200);
    }

    // Fetch availability for a date
    public function getAvailability(Request $request, $date)
    {
        $tutor = auth()->user()->tutorProfile;
        if (!$tutor) return $this->error([], 'Tutor profile not found', 404);

        $availability = Availability::with('slots.fromSlot', 'slots.toSlot')
            ->where('tutor_profile_id', $tutor->id)
            ->where('date', $date)
            ->first();

        if (!$availability) {
            return $this->error([], 'No availability found for this date', 404);
        }

        return $this->success($availability, 'Availability fetched successfully', 200);
    }

    private function slotRange(int $from, int $to): array
    {
        if ($to > $from) {
            return range($from, $to - 1);
        }

        $part1 = range($from, 48);
        $part2 = ($to - 1) >= 1 ? range(1, $to - 1) : [];
        return array_merge($part1, $part2);
    }

    private function rangesOverlap(array $r1, array $r2): bool
    {
        return count(array_intersect($r1, $r2)) > 0;
    }


    public function storeAvailability(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date'              => 'required|date|after_or_equal:today',
            'availability_type' => 'required|in:available,blackout,out_of_town,vacation',
            'note'              => 'nullable|string',
            'slots'             => 'required_if:availability_type,available|array|min:1',
            'slots.*.from_slot_id' => 'required_with:slots|exists:slots,id',
            'slots.*.to_slot_id'   => 'required_with:slots|exists:slots,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation failed', 422);
        }

        $tutor = auth()->user()->tutorProfile;
        if (!$tutor) {
            return $this->error([], 'Tutor profile not found', 404);
        }


        if ($request->availability_type !== 'available') {
            $availability = Availability::updateOrCreate(
                [
                    'tutor_profile_id' => $tutor->id,
                    'date'             => $request->date,
                ],
                [
                    'availability_type' => $request->availability_type,
                    'note'              => $request->note,
                ]
            );

            $availability->slots()->delete();

            return $this->success($availability, 'Availability updated successfully', 200);
        }

        $submittedSlots = $request->slots;

        foreach ($submittedSlots as $s) {
            $from = (int)$s['from_slot_id'];
            $to   = (int)$s['to_slot_id'];

            $diff = $to > $from ? $to - $from : ($to + 48) - $from;

            if (!in_array($diff, [1, 2, 3], true)) {
                return $this->error([], "Invalid slot duration for {$from}–{$to}. Allowed durations: 30, 60, or 90 minutes.", 422);
            }
        }

        $submittedRanges = [];
        $seenKeys = [];

        foreach ($submittedSlots as $s) {
            $from = (int)$s['from_slot_id'];
            $to   = (int)$s['to_slot_id'];
            $key  = "{$from}-{$to}";

            if (isset($seenKeys[$key])) {
                return $this->error([], "Duplicate slot in request: {$from}–{$to}", 422);
            }
            $seenKeys[$key] = true;

            $range = $this->slotRange($from, $to);
            $submittedRanges[] = [
                'from'  => $from,
                'to'    => $to,
                'range' => $range,
                'key'   => $key,
            ];
        }

        $count = count($submittedRanges);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                if ($this->rangesOverlap($submittedRanges[$i]['range'], $submittedRanges[$j]['range'])) {
                    return $this->error([], "Overlap detected between submitted slots {$submittedRanges[$i]['from']}–{$submittedRanges[$i]['to']} and {$submittedRanges[$j]['from']}–{$submittedRanges[$j]['to']}", 422);
                }
            }
        }

        $existingSlots = AvailabilitySlot::whereHas('availability', function ($q) use ($tutor, $request) {
            $q->where('tutor_profile_id', $tutor->id)
              ->where('date', $request->date);
        })->get();

        $existingRanges = [];
        foreach ($existingSlots as $es) {
            $existingRanges[] = [
                'id'    => $es->id,
                'from'  => (int)$es->from_slot_id,
                'to'    => (int)$es->to_slot_id,
                'range' => $this->slotRange((int)$es->from_slot_id, (int)$es->to_slot_id),
            ];
        }

        foreach ($submittedRanges as $sr) {
            foreach ($existingRanges as $er) {
                if ($sr['from'] === $er['from'] && $sr['to'] === $er['to']) {
                    return $this->error([], "Duplicate slot already exists: {$sr['from']}–{$sr['to']}", 422);
                }

                if ($this->rangesOverlap($sr['range'], $er['range'])) {
                    return $this->error([], "Slot {$sr['from']}–{$sr['to']} overlaps with existing slot {$er['from']}–{$er['to']}", 422);
                }
            }
        }

        $availability = Availability::updateOrCreate(
            [
                'tutor_profile_id' => $tutor->id,
                'date'             => $request->date,
            ],
            [
                'availability_type' => 'available',
                'note'              => $request->note,
            ]
        );

        foreach ($submittedRanges as $sr) {
            $availability->slots()->create([
                'from_slot_id' => $sr['from'],
                'to_slot_id'   => $sr['to'],
            ]);
        }

        return $this->success(
            $availability->load('slots.fromSlot', 'slots.toSlot'),
            'Availability and slots saved successfully',
            200
        );
    }


    public function updateSlot(Request $request, $slotId)
    {
        $validator = Validator::make($request->all(), [
            'from_slot_id' => 'required|exists:slots,id',
            'to_slot_id'   => 'required|exists:slots,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Validation failed', 422);
        }

        $slot = AvailabilitySlot::find($slotId);
        if (!$slot) {
            return $this->error([], 'Slot not found', 404);
        }

        $availability = $slot->availability;
        if (!$availability) {
            return $this->error([], 'Parent availability not found', 404);
        }

        if ($availability->availability_type !== 'available') {
            return $this->error([], 'Cannot modify slots for a non-available day', 422);
        }

        $newFrom = (int)$request->from_slot_id;
        $newTo   = (int)$request->to_slot_id;

        $diff = $newTo > $newFrom ? $newTo - $newFrom : ($newTo + 48) - $newFrom;
        if (!in_array($diff, [1, 2, 3], true)) {
            return $this->error([], "Invalid slot duration for {$newFrom}–{$newTo}. Allowed: 30, 60 or 90 minutes.", 422);
        }

        $newRange = $this->slotRange($newFrom, $newTo);

        $otherSlots = $availability->slots()->where('id', '!=', $slot->id)->get();

        foreach ($otherSlots as $os) {
            $otherRange = $this->slotRange((int)$os->from_slot_id, (int)$os->to_slot_id);

            if ($os->from_slot_id == $newFrom && $os->to_slot_id == $newTo) {
                return $this->error([], 'A slot with the same range already exists', 422);
            }

            if ($this->rangesOverlap($newRange, $otherRange)) {
                return $this->error([], "Updated slot {$newFrom}–{$newTo} overlaps with existing slot {$os->from_slot_id}–{$os->to_slot_id}", 422);
            }
        }

        $slot->update([
            'from_slot_id' => $newFrom,
            'to_slot_id'   => $newTo,
        ]);

        return $this->success($slot->load('fromSlot', 'toSlot'), 'Slot updated successfully', 200);
    }

    // Delete a specific slot
    public function deleteSlot($slotId)
    {
        $slot = AvailabilitySlot::find($slotId);
        if (!$slot) return $this->error([], 'Slot not found', 404);

        $slot->delete();
        return $this->success([], 'Slot deleted successfully', 200);
    }
}
