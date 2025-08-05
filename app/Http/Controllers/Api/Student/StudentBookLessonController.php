<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use App\Models\TutorProfile;

class StudentBookLessonController extends Controller
{
    use ApiResponse;

    protected $googleCalendarService;

    public function __construct(GoogleCalendarService $googleCalendarService)
    {
        $this->googleCalendarService = $googleCalendarService;
    }

    public function bookLesson(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tutor_profile_id' => 'required|exists:tutor_profiles,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'required|in:regular,trial',
            'date' => 'required',
            'price' => 'required|numeric',
            'start_time' => 'required',
            'end_time' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = auth()->user();
        $studentProfile = $user->studentProfile;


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

        // Trial Lesson Restriction
        if ($request->type == 'trial') {
            $trialExists = Lesson::where('student_profile_id', $studentProfile->id)
                ->where('type', 'trial')
                ->exists();

            if ($trialExists) {
                return $this->error([], 'You have already taken a trial class. Book a regular class.', 422);
            }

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
        }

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

        // === Generate Google Meet Link ===
        // $eventDetails = [
        //     'summary' => 'Lesson with ' . $user->name,
        //     'start' => $startDateTime,
        //     'end' => $endDateTime
        // ];

        // $googleEvent = $this->googleCalendarService->createEventWithMeet($eventDetails);
        $tutorProfile = TutorProfile::with('user')->find($request->tutor_profile_id);

        if (!$tutorProfile) {
            return $this->error([], 'Tutor not found', 404);
        }

        $eventDetails = [
            'summary' => 'Lesson with ' . $user->name,
            'start' => $startDateTime,
            'end' => $endDateTime,
            'student_email' => $studentProfile->user->email,
            'tutor_email' => $tutorProfile->user->email,
        ];

        $googleEvent = $this->googleCalendarService->createEventWithMeet($eventDetails);



        if (!$googleEvent) {
            return $this->error([], 'Failed to create Google Meet link', 500);
        }

        $lesson = Lesson::create([
            'tutor_profile_id' => $request->tutor_profile_id,
            'student_profile_id' => $studentProfile->id,
            'subject_id' => $request->subject_id,
            'type' => $request->type,
            'date' => $parsedDate,
            'price' => $request->price,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'duration' => (strtotime($request->end_time) - strtotime($request->start_time)) / 60,
            'meeting_url' => $googleEvent['meet_link'],
            'google_event_id' => $googleEvent['event_id'],
            'status' => 'pending',
        ]);

        $lesson->load('tutorProfile', 'studentProfile', 'subject');

        return $this->success($lesson, 'Lesson Booked Successfully', 200);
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
    \Log::debug("Current Time (Tutor): " . $nowInTutorTimezone);
    \Log::debug("Current Time (Student): " . $nowInStudentTimezone);
    \Log::debug("Start Time: " . $startDateTime);
    \Log::debug("Early Join Time: " . $earlyJoinTime);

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


}
