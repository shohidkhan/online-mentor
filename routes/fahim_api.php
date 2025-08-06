<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TutorOnboardingController;
use App\Http\Controllers\Api\StudentOnboardingController;
use App\Http\Controllers\Api\TutorDashboardController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\TutorProfileController;
use App\Http\Controllers\Api\TutorController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\EarningController;
use App\Http\Controllers\Api\StripeConnectController;
use App\Http\Controllers\Api\TutorAvailabilityController;


// Tutor Dashboard API
Route::group(['middleware' => ['jwt.verify','tutor']], function () {
    Route::controller(TutorDashboardController::class)->prefix('tutor')->group(function () {
        Route::get('/monthly-stats', 'monthlyStatistics');
        Route::get('/today-lessons', 'todayLessons');
        Route::get('/weekly-overview', 'weeklyOverview');
    	Route::get('/my-classes', 'myClasses');
        Route::get('/calendar-days', 'calendarDays');
        Route::get('/calendar-slots', 'slotsForDate');
    });

    Route::post('/tutor/onboarding', [TutorOnboardingController::class, 'store']);
    Route::get('/tutor/reviews', [ReviewController::class, 'tutorReviews']);
    Route::get('/student-profile/{id}', [StudentController::class, 'show']);
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/tutor/settings/update', [TutorProfileController::class, 'updateSettings']);

    Route::get('/tutor/earnings-summary', [EarningController::class, 'tutorEarningsSummary']);
    Route::get('/tutor/monthly-earnings', [EarningController::class, 'monthlyEarningOverview']);
    Route::get('/tutor/performance-summary', [EarningController::class, 'tutorPerformanceOverview']);
    Route::get('/tutor/earnings/history', [EarningController::class, 'earningHistory']);


    Route::get('/days', [TutorAvailabilityController::class, 'days']);
    Route::get('/slots', [TutorAvailabilityController::class, 'slots']);

    Route::prefix('/tutor/availability')->group(function () {
        Route::get('/', [TutorAvailabilityController::class, 'index']);

        Route::post('/slots', [TutorAvailabilityController::class, 'storeSlots']);
        Route::delete('/slots/{id}', [TutorAvailabilityController::class, 'deleteSlot']);

        Route::get('/special-days', [TutorAvailabilityController::class, 'listSpecialDays']);
        Route::post('/special-days', [TutorAvailabilityController::class, 'storeOrUpdateSpecialDay']);
        Route::delete('/special-days/{id}', [TutorAvailabilityController::class, 'deleteSpecialDay']);
    });

    Route::post('/stripe/connect', [StripeConnectController::class, 'connect']);


    // Route::controller(TutorSpecialDayController::class)->prefix('tutor/special-days')->group(function () {
    //     Route::post('/', 'storeOrUpdate');
    //     Route::get('/',  'index');
    //     Route::delete('/{id}', 'destroy');
    // });
});

Route::group(['middleware' => ['jwt.verify']], function() {
    Route::post('/student/onboarding', [StudentOnboardingController::class, 'store']);
    Route::post('/report-submit', [ReportController::class, 'reportProblem']);
    Route::post('/contact-admin', [ReportController::class, 'contactAdmin']);


    Route::get('/tutor/reviews', [ReviewController::class, 'tutorReviews']);
    Route::get('/student-profile/{id}', [StudentController::class, 'show']);
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/tutor/settings/update', [TutorProfileController::class, 'updateSettings']);
});

Route::controller(HomeController::class)->group(function () {
    Route::get('/subjects', 'getSubjects');
    Route::get('/tutors', 'getTutors');
    Route::get('/tutor/{id}','viewTutor');
    Route::get('/tutors-count-country','getTutorsCountFromContries');
    Route::get('/tutors/search-by-subject', 'searchTutorsBySubject');
    Route::post('/tutors/filter-by-subject','filterTutorsBySubjectTag');
});

Route::get('/tutors/find', [TutorController::class, 'findTutors']);



Route::controller(StripeConnectController::class)->group(function () {
    Route::get('/connect/success', 'success')->name('connect.success');
    Route::get('/connect/cancel', 'cancel')->name('connect.cancel');
});


