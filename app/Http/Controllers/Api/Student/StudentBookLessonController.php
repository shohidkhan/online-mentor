<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Transaction;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use App\Models\TutorProfile;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Checkout\Session;

class StudentBookLessonController extends Controller
{
    use ApiResponse;

    protected $googleCalendarService;

    // public function __construct(GoogleCalendarService $googleCalendarService)
    // {
    //     $this->googleCalendarService = $googleCalendarService;

    //     Stripe::setApiKey(config('services.stripe.secret_key'));
    // }
    public function __construct()
    {
        // $this->googleCalendarService = $googleCalendarService;

        Stripe::setApiKey(config('services.stripe.secret_key'));
    }

    public function bookLesson(Request $request)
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

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = auth()->user();
        $studentProfile = $user->load('studentProfile');

        // return $studentProfile;

        // Handle date formats d-m-y or Y-m-d
        $date = $request->date;
        if (preg_match('/\d{2}-\d{2}-\d{2}/', $date)) {
            $parsedDate = Carbon::createFromFormat('d-m-y', $date)->format('Y-m-d');
        } else {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d');
        }

        // Combine and convert to google meet format
        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', $parsedDate . ' ' . $request->start_time)->format('Y-m-d\TH:i:s');
        $endDateTime = Carbon::createFromFormat('Y-m-d H:i', $parsedDate . ' ' . $request->end_time)->format('Y-m-d\TH:i:s');

        // Prevent booking in past
        if (Carbon::parse($startDateTime)->isPast()) {
            return $this->error([], 'You cannot book a lesson in the past.', 422);
        }

        $tutorProfile = TutorProfile::with('user')->find($request->tutor_profile_id);
        // return $tutorProfile;
        if (!$tutorProfile) {
            return $this->error([], 'Tutor not found', 404);
        }

        // Trial Lesson Restriction
        if ($request->type == 'trial') {
            $trialExists = Lesson::where('student_profile_id', $request->tutor_profile_id)
                ->where('type', 'trial')
                ->exists();

            if ($trialExists) {
                return $this->error([], 'You have already taken a trial class. Book a regular class.', 422);
            }

            $tutorPriceForHalfHour = $tutorProfile->lesson_price / 2;
            $tutorFee = $tutorPriceForHalfHour / 2;

            $adminFee = $tutorPriceForHalfHour / 2;

            $tax = round($tutorPriceForHalfHour * 0.1);
            $serviceFee = 5;

            $totalPlatformFee = $adminFee + $tax + $serviceFee;

            $total_price = $totalPlatformFee + $tutorFee;


            // Force trial duration to 30 mins
            $endDateTime = Carbon::createFromFormat('Y-m-d H:i', $parsedDate . ' ' . $request->start_time)
                ->addMinutes(30)
                ->format('Y-m-d\TH:i:s');

            $request->end_time = Carbon::createFromFormat('Y-m-d\TH:i:s', $endDateTime)->format('H:i');
        }

        // Regular Class Duration Check
        if ($request->type == 'regular') {
            $duration = (strtotime($request->end_time) - strtotime($request->start_time)) / 60;
            if (!in_array($duration, [30, 60, 90])) {
                return $this->error([], 'Regular class duration must be 30, 60, or 90 minutes.', 422);
            }

            $tutorFee = round($tutorProfile->lesson_price * 0.75, 2);
            $adminFee = round($tutorProfile->lesson_price * 0.25, 2);
            $tax = round($tutorProfile->lesson_price * 0.1, 2);
            $serviceFee = 5;
            $totalPlatformFee = $adminFee + $tax + $serviceFee;

            $total_price = $totalPlatformFee + $tutorFee;
        }

        // return [
        //     'lesson_fee' =>$tutorProfile->lesson_price,
        //     'totalPlatformFee' => $totalPlatformFee,
        //     'tutorFee' => $tutorFee,
        //     'price' => $total_price,
        // ];

        // return $studentProfile;

        // Check Student & Tutor Availability
        $isLessonExists = Lesson::where('student_profile_id', $studentProfile->id)
            ->where('tutor_profile_id', $request->tutor_profile_id)
            ->where('date', $parsedDate)
            ->where('start_time', $request->start_time)
            ->exists();

        if ($isLessonExists) {
            return $this->error([], 'You already have a lesson on this date & time.', 422);
        }

        $isTutorBooked = Lesson::where('tutor_profile_id', $request->tutor_profile_id)
            ->where('date', $parsedDate)
            ->where('start_time', $request->start_time)
            ->exists();

        if ($isTutorBooked) {
            return $this->error([], 'Tutor is not available on this date & time.', 422);
        }

        $eventDetails = [
            'summary' => 'Lesson with ' . $user->name,
            'start' => $startDateTime,
            'end' => $endDateTime,
            'student_email' => $user->email,
            'tutor_email' => $tutorProfile->user->email,
        ];

        // return $eventDetails;

        // $googleEvent = $this->googleCalendarService->createEventWithMeet($eventDetails);

        // if (!$googleEvent) {
        //     return $this->error([], 'Failed to create Google Meet link', 500);
        // }
        // return  $total_price;

        if(!$tutorProfile->stripe_account_id || !$tutorProfile->stripe_account_status == 'Enabled') {
            return $this->error([], 'You can not book lesson for this tutor due to payment issue', 404);
        }
        // dd($studentProfile->studentProfile->id);
        $checkoutSession = Session::create([
                'payment_method_types' => ['card'],
                'line_items'           => [[
                    'price_data' => [
                        'currency'     => 'usd',
                        'unit_amount'  =>  $total_price * 100,
                        'product_data' => [
                            'name' => $tutorProfile->user->name,
                        ],
                    ],
                    'quantity'   => 1,
                ]],
                'customer_email'       => $user->email,
                'mode'                 => 'payment',
                'success_url'          => route('checkout.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'           => route('checkout.cancel') . '?redirect_url=' . $request->get('cancel_redirect_url'),
                'payment_intent_data'  => [
                    // 'capture_method'         => 'manual', // <--- ✅ Payment hold
                    'application_fee_amount' =>  $totalPlatformFee *100,
                    'transfer_data'          => [
                        'destination' => $tutorProfile->stripe_account_id,
                    ],
                ],
                'metadata' => [
                    'student_profile_id'   => $studentProfile->studentProfile->id,
                    'tutor_profile_id'     => $tutorProfile->id,
                    'subject_id'           => $request->subject_id,
                    'type'                 => $request->type,
                    'date'                 => $parsedDate,
                    'price'                => $tutorProfile->lesson_price,
                    'start_time'           => $request->start_time,
                    'end_time'             => $request->end_time,
                    'tax'                  => $tax,
                    'platform_fee'         => $serviceFee,
                    'tutor_fee'            => $tutorFee,
                    'admin_fee'            => $adminFee,
                    'duration'             => (strtotime($request->end_time) - strtotime($request->start_time)) / 60,
                    // 'meeting_url'       => $googleEvent['meet_link'],
                    // 'google_event_id'         => $googleEvent['event_id'],
                    // 'service_fee'          => $craftsperson->craftsperson->price,
                    // 'amount'               => $totalAmountInCents / 100,
                    'success_redirect_url' =>$request->success_redirect_url,
                    'cancel_redirect_url'  => $request->cancel_redirect_url,
                ],
            ]);





        // $lesson->load('tutorProfile', 'studentProfile', 'subject');

        return $this->success($checkoutSession->url, 'payment url generated', 200);
    }

    public function rescheduleLesson(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $lesson = Lesson::find($id);

        if (!$lesson) {
            return $this->error([], 'Lesson not found', 404);
        }

        if (in_array($lesson->status, ['completed', 'cancelled'])) {
            return $this->error([], 'You can not reschedule this lesson', 422);
        }

        // Handle date formats d-m-y or Y-m-d
        $date = $request->date;
        if (preg_match('/\d{2}-\d{2}-\d{2}/', $date)) {
            $parsedDate = Carbon::createFromFormat('d-m-y', $date)->format('Y-m-d');
        } else {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d');
        }

        // Combine and convert to RFC3339
        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', $parsedDate . ' ' . $request->start_time)->format('Y-m-d\TH:i:s');
        $endDateTime = Carbon::createFromFormat('Y-m-d H:i', $parsedDate . ' ' . $request->end_time)->format('Y-m-d\TH:i:s');

        // Update Google Calendar Event
        $eventDetails = [
            'event_id' => $lesson->google_event_id,
            'summary' => 'Rescheduled Lesson with ' . $lesson->studentProfile->user->name,
            'start' => $startDateTime,
            'end' => $endDateTime
        ];

        $updatedEvent = $this->googleCalendarService->updateEventWithMeet($eventDetails);

        if (!$updatedEvent) {
            return $this->error([], 'Failed to update Google Meet link', 500);
        }

        $lesson->update([
            'date' => $parsedDate,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'duration' => (strtotime($request->end_time) - strtotime($request->start_time)) / 60,
            'meeting_url' => $updatedEvent['meet_link'],
        ]);

        return $this->success($lesson, 'Lesson Rescheduled Successfully', 200);
    }


    public function joinMeeting($id)
    {
        $lesson = Lesson::find($id);

        if (!$lesson) {
            return $this->error([], 'Lesson not found', 404);
        }

        $now = now(); // Get current time in UTC (default for Laravel)

        // Tutor's and student's timezone, adjust based on the stored values
        $tutorTimezone = $lesson->tutorProfile->timezone ?? 'UTC'; // Default to UTC if no timezone set
        $studentTimezone = $lesson->studentProfile->timezone ?? 'UTC'; // Default to UTC if no timezone set

        // Convert the current time to the tutor's and student's local timezones
        $nowInTutorTimezone = $now->copy()->setTimezone($tutorTimezone);
        $nowInStudentTimezone = $now->copy()->setTimezone($studentTimezone);

        // Convert the meeting times to the tutor's local timezone
        $startDateTime = Carbon::parse($lesson->date . ' ' . $lesson->start_time)->setTimezone($tutorTimezone);
        $endDateTime = Carbon::parse($lesson->date . ' ' . $lesson->end_time)->setTimezone($tutorTimezone);

        // Calculate the early join time (15 minutes before start)
        $earlyJoinTime = $startDateTime->subMinutes(15);

        // Debugging: Log the relevant times
        Log::debug("Current Time (Tutor): " . $nowInTutorTimezone);
        Log::debug("Current Time (Student): " . $nowInStudentTimezone);
        Log::debug("Start Time: " . $startDateTime);
        Log::debug("Early Join Time: " . $earlyJoinTime);

        // Check if the current time is before the early join time in tutor's timezone
        if ($nowInTutorTimezone->lt($earlyJoinTime)) {
            return $this->error([], 'You can join the meeting 15 minutes before the start time.', 403);
        }

        // Check if the current time is after the end time in tutor's timezone
        if ($nowInTutorTimezone->gt($endDateTime)) {
            return $this->error([], 'Meeting finished, link expired.', 403);
        }

        // Return the meeting URL if everything is valid, and also the times converted to the student's timezone
        $startDateTimeInStudentTimezone = $startDateTime->setTimezone($studentTimezone);
        $endDateTimeInStudentTimezone = $endDateTime->setTimezone($studentTimezone);

        return $this->success([
            'meeting_url' => $lesson->meeting_url,
            'start_time' => $startDateTimeInStudentTimezone,  // Time in student's local timezone
            'end_time' => $endDateTimeInStudentTimezone     // Time in student's local timezone
        ], 'You can now join the meeting', 200);
    }



    public function checkoutSuccess(Request $request)  {
            if (! $request->query('session_id')) {
                return $this->error([], 'Session ID not found.', 200);
            }
            DB::beginTransaction();
            try{
                $sessionId = $request->query('session_id');
                $checkoutSession = Session::retrieve($sessionId);
                $metadata = $checkoutSession->metadata;
                $success_redirect_url = $metadata->success_redirect_url ?? '';

                $lesson = Lesson::create([
                    'tutor_profile_id' => $metadata->tutor_profile_id,
                    'student_profile_id' => $metadata->student_profile_id,
                    'subject_id' => $metadata->subject_id,
                    'type' => $metadata->type,
                    'date' => $metadata->date,
                    'price' => $metadata->price,
                    'start_time' => $metadata->start_time,
                    'end_time' => $metadata->end_time,
                    'duration' => (strtotime($request->end_time) - strtotime($request->start_time)) / 60,
                    // 'meeting_url' => $metadata->meet_link,
                    // 'google_event_id' => $metadata->event_id,
                    'status' => 'pending',
                ]);

                Transaction::create([
                    'lesson_id' => $lesson->id,
                    'tutor_profile_id' => $metadata->tutor_profile_id,
                    'student_profile_id' => $metadata->student_profile_id,
                    'platform_fee' => $metadata->platform_fee,
                    'tutor_fee' => $metadata->tutor_fee,
                    'admin_fee' => $metadata->admin_fee,
                    'tax' => $metadata->tax,
                ]);

                // $ugcCreator = UGCProfile::with('user')->find($metadata->ugc_creator_id);
                // $company = CompanyProfile::with('user')->find($metadata->company_id);
                // $ugcCreator->user->notify(new PaymentNotification($ugcCreator,$company,$metadata->ugc_fee));
                DB::commit();
                return redirect($success_redirect_url);
            }catch(Exception $e){
                DB::rollBack();
                return $this->error([],$e->getMessage(),500);
            }
    }

    public function checkoutCancel(Request $request){
        return redirect($request->cancel_redirect_url);
    }




}
