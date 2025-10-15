<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Transaction;
use App\Traits\ApiResponse;
use App\Services\GoogleCalendarService;
use App\Models\TutorProfile;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class StudentBookLessonController extends Controller
{
    use ApiResponse;

    protected $googleCalendarService;

    public function __construct(GoogleCalendarService $googleCalendarService)
    {
        $this->googleCalendarService = $googleCalendarService;
        Stripe::setApiKey(config('services.stripe.secret_key'));
    }

    public function bookLesson(Request $request)
    {
        $validated = $this->validateRequest($request);
        if ($validated !== true) return $validated;

        $user = auth()->user();
        $studentProfile = $user->studentProfile;
        $tutorProfile = TutorProfile::with('user')->find($request->tutor_profile_id);
        if (!$tutorProfile) return $this->error([], 'Tutor not found', 404);

        $timezone = $request->timezone ?? $studentProfile->timezone ?? 'UTC';
        $parsedDate = $this->parseDate($request->date);

        // Parse start/end in student timezone
        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$parsedDate} {$request->start_time}", $timezone);
        $endDateTime   = Carbon::createFromFormat('Y-m-d H:i', "{$parsedDate} {$request->end_time}", $timezone);

        // Convert to UTC for DB and calendar
        $startUTC = $startDateTime->copy()->setTimezone('UTC');
        $endUTC   = $endDateTime->copy()->setTimezone('UTC');

        if ($startUTC->isPast()) {
            return $this->error([], 'You cannot book a lesson in the past.', 422);
        }

        if ($request->type === 'trial' && $this->trialAlreadyTaken($request)) {
            return $this->error([], 'You have already taken a trial class. Book a regular class.', 422);
        }
        // dd($studentProfile->id);
        [$tutorFee, $adminFee, $tax, $serviceFee, $totalPrice, $duration, $endUTC] =
            $this->calculatePricing($request, $tutorProfile, $startUTC, $endUTC);

        if ($this->timeSlotConflict($studentProfile->id, $tutorProfile->id, $startUTC, $endUTC)) {
            return $this->error([], 'You already have a lesson on this date & time.', 422);
        }

        if ($this->tutorUnavailable($tutorProfile->id, $startUTC, $endUTC,$parsedDate)) {
            return $this->error([], 'Tutor is not available on this date & time.', 422);
        }

        return $this->tutorUnavailable($tutorProfile->id, $startUTC, $endUTC,$parsedDate);

        $googleEvent = $this->googleCalendarService->createEventWithMeet([
            'summary' => 'Lesson with ' . $user->name,
            'start' => $startUTC->toAtomString(),
            'end' => $endUTC->toAtomString(),
            'student_email' => $user->email,
            'tutor_email' => $tutorProfile->user->email,
        ]);

        if (!$googleEvent) return $this->error([], 'Failed to create Google Meet link', 500);
        if (!$tutorProfile->stripe_account_id || $tutorProfile->stripe_account_status !== 'Enabled') {
            return $this->error([], 'You can not book lesson because tutor is not connected to Stripe', 404);
        }

        $checkoutSession = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => (int) round($totalPrice * 100),
                    'product_data' => ['name' => $tutorProfile->user->name],
                ],
                'quantity' => 1,
            ]],
            'customer_email' => $user->email,
            'mode' => 'payment',
            'success_url' => route('checkout.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel') . '?redirect_url=' . $request->cancel_redirect_url,
            'payment_intent_data' => [
                'application_fee_amount' => (int) round(($adminFee + $tax + $serviceFee) * 100),
                'transfer_data' => ['destination' => $tutorProfile->stripe_account_id],
            ],
            'metadata' => [
                'student_profile_id' => $studentProfile->id,
                'tutor_profile_id' => $tutorProfile->id,
                'subject_id' => $request->subject_id,
                'type' => $request->type,
                'date' => $parsedDate,
                'price' => $tutorProfile->lesson_price,
                'start_time' => $startUTC->format('H:i'),
                'end_time' => $endUTC->format('H:i'),
                'duration' => $duration,
                'tax' => $tax,
                'platform_fee' => $serviceFee,
                'tutor_fee' => $tutorFee,
                'admin_fee' => $adminFee,
                'meeting_url' => $googleEvent['meet_link'],
                'google_event_id' => $googleEvent['event_id'],
                'success_redirect_url' => $request->success_redirect_url,
                'cancel_redirect_url' => $request->cancel_redirect_url,
            ],
        ]);

        return $this->success($checkoutSession->url, 'Payment URL generated.', 200);
    }

    public function rescheduleLesson(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        if ($validator->fails()) return $this->error($validator->errors(), $validator->errors()->first(), 422);

        $lesson = Lesson::find($id);
        if (!$lesson) return $this->error([], 'Lesson not found', 404);
        if (in_array($lesson->status, ['completed', 'cancelled'])) {
            return $this->error([], 'Cannot reschedule this lesson', 422);
        }

        $timezone = $lesson->studentProfile->timezone ?? 'UTC';
        $parsedDate = $this->parseDate($request->date);
        $start = Carbon::createFromFormat('Y-m-d H:i', "{$parsedDate} {$request->start_time}", $timezone)->setTimezone('UTC');
        $end   = Carbon::createFromFormat('Y-m-d H:i', "{$parsedDate} {$request->end_time}", $timezone)->setTimezone('UTC');

        $event = $this->googleCalendarService->updateEventWithMeet([
            'event_id' => $lesson->google_event_id,
            'summary' => 'Rescheduled Lesson with ' . $lesson->studentProfile->user->name,
            'start' => $start->toAtomString(),
            'end' => $end->toAtomString()
        ]);

        if (!$event) return $this->error([], 'Failed to update Google Meet link', 500);

        $lesson->update([
            'date' => $parsedDate,
            'start_time' => $start->format('H:i'),
            'end_time' => $end->format('H:i'),
            'duration' => $end->diffInMinutes($start),
            'meeting_url' => $event['meet_link'],
        ]);

        return $this->success($lesson, 'Lesson Rescheduled Successfully', 200);
    }

    public function joinMeeting($id)
    {
        $lesson = Lesson::find($id);
        if (!$lesson) return $this->error([], 'Lesson not found', 404);

        $now = now();
        $tutorTz = $lesson->tutorProfile->timezone ?? 'UTC';
        $studentTz = $lesson->studentProfile->timezone ?? 'UTC';

        $start = Carbon::parse($lesson->start_time, 'UTC')->setTimezone($tutorTz);
        $end   = Carbon::parse($lesson->end_time, 'UTC')->setTimezone($tutorTz);
        $earlyJoin = $start->copy()->subMinutes(15);
        $nowTutor = $now->copy()->setTimezone($tutorTz);

        if ($nowTutor->lt($earlyJoin)) {
            return $this->error([], 'You can join 15 minutes before the meeting.', 403);
        }

        if ($nowTutor->gt($end)) {
            return $this->error([], 'Meeting finished, link expired.', 403);
        }

        return $this->success([
            'meeting_url' => $lesson->meeting_url,
            'start_time' => Carbon::parse($lesson->start_time, 'UTC')->setTimezone($studentTz),
            'end_time' => Carbon::parse($lesson->end_time, 'UTC')->setTimezone($studentTz)
        ], 'You can now join the meeting', 200);
    }

    public function checkoutSuccess(Request $request)
    {
        if (!$request->query('session_id')) {
            return $this->error([], 'Session ID not found.', 200);
        }

        DB::beginTransaction();
        try {
            $session = Session::retrieve($request->query('session_id'));
            $m = $session->metadata;

            $lesson = Lesson::create([
                'tutor_profile_id' => $m->tutor_profile_id,
                'student_profile_id' => $m->student_profile_id,
                'subject_id' => $m->subject_id,
                'type' => $m->type,
                'date' => $m->date,
                'price' => $m->price,
                'start_time' => $m->start_time,
                'end_time' => $m->end_time,
                'meeting_url' => $m->meeting_url,
                'google_event_id' => $m->google_event_id,
                'duration' => (strtotime($m->end_time) - strtotime($m->start_time)) / 60,
                'status' => 'pending',
            ]);

            Transaction::create([
                'lesson_id' => $lesson->id,
                'tutor_profile_id' => $m->tutor_profile_id,
                'student_profile_id' => $m->student_profile_id,
                'platform_fee' => $m->platform_fee,
                'tutor_fee' => $m->tutor_fee,
                'admin_fee' => $m->admin_fee,
                'tax' => $m->tax,
            ]);

            DB::commit();
            return redirect($m->success_redirect_url);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->error([], $e->getMessage(), 500);
        }
    }

    public function checkoutCancel(Request $request)
    {
        return redirect($request->cancel_redirect_url);
    }

    // === Helpers ===

    protected function validateRequest($request)
    {
        $validator = Validator::make($request->all(), [
            'tutor_profile_id' => 'required|exists:tutor_profiles,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'required|in:regular,trial',
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'success_redirect_url' => 'required|url',
            'cancel_redirect_url' => 'required|url',
        ]);

        // duration must be 30, 60, or 90 minutes
        $start = strtotime($request->start_time);
        $end = strtotime($request->end_time);
        $duration = ($end - $start) / 60;

        if (!in_array($duration, [30, 60, 90])) {
            return $this->error([], 'Lesson duration must be 30, 60, or 90 minutes.', 422);
        }

        return $validator->fails()
            ? $this->error($validator->errors(), $validator->errors()->first(), 422)
            : true;
    }

    protected function parseDate($date)
    {
        return preg_match('/\d{2}-\d{2}-\d{2}/', $date)
            ? Carbon::createFromFormat('d-m-y', $date)->format('Y-m-d')
            : Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d');
    }

    protected function trialAlreadyTaken($request)
    {
        return Lesson::where([
            'tutor_profile_id' => $request->tutor_profile_id,
            'type' => 'trial'
        ])->exists();
    }

    protected function calculatePricing($request, $tutorProfile, $start, $end)
    {
        $serviceFee = 5;
        $duration = (strtotime($request->end_time) - strtotime($request->start_time)) / 60;

        if ($request->type === 'trial') {
            $lessonPrice = $tutorProfile->lesson_price / 2;
            $tutorFee = $lessonPrice / 2;
            $adminFee = $lessonPrice / 2;
            $tax = round($lessonPrice * 0.1);
            $total = $tutorFee + $adminFee + $tax + $serviceFee;

            $end = $start->copy()->addMinutes(30);
            return [$tutorFee, $adminFee, $tax, $serviceFee, $total, 30, $end];
        }

        if (!in_array($duration, [30, 60, 90])) {
            throw new Exception('Invalid duration for regular class.');
        }

        $tutorFee = round($tutorProfile->lesson_price * 0.75, 2);
        $adminFee = round($tutorProfile->lesson_price * 0.25, 2);
        $tax = round($tutorProfile->lesson_price * 0.1, 2);
        $total = $tutorFee + $adminFee + $tax + $serviceFee;

        return [$tutorFee, $adminFee, $tax, $serviceFee, $total, $duration, $end];
    }

    protected function timeSlotConflict($studentId, $tutorId, $startUTC, $endUTC)
    {
        return Lesson::where('student_profile_id', $studentId)
            ->where('tutor_profile_id', $tutorId)
            ->where(function($q) use ($startUTC, $endUTC) {
                $q->whereBetween('start_time', [$startUTC->format('H:i'), $endUTC->format('H:i')])
                  ->orWhereBetween('end_time', [$startUTC->format('H:i'), $endUTC->format('H:i')]);
            })->exists();
    }

    protected function tutorUnavailable($tutorId, $startUTC, $endUTC, $date)
    {
        $start = $startUTC->format('H:i:s');
        $end = $endUTC->format('H:i:s');


        return Lesson::whereDate('date', $date);

        return Lesson::where('tutor_profile_id', $tutorId)
            ->where('date', $date) // ✅ date check outside
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start, $end]) // starts inside range
                ->orWhereBetween('end_time', [$start, $end]) // ends inside range
                ->orWhere(function ($q2) use ($start, $end) { // fully overlaps
                    $q2->where('start_time', '<=', $start)
                        ->where('end_time', '>=', $end);
                });
            })
            ->exists();
    }

}