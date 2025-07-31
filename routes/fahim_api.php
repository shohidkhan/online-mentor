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


// OnBoarding API



// Tutor Dashboard API
Route::group(['middleware' => ['jwt.verify']], function () {
    Route::controller(TutorDashboardController::class)->prefix('tutor')->group(function () {
        Route::get('/monthly-stats', 'monthlyStatistics');
        Route::get('/today-lessons', 'todayLessons');
        Route::get('/weekly-overview', 'weeklyOverview');
    	Route::get('/my-classes', 'myClasses');
        Route::get('/calendar-days', 'calendarDays');
        Route::get('/calendar-slots', 'slotsForDate');
    });
    Route::post('/tutor/specialties', [TutorProfileController::class, 'updateSpecialties']);
    Route::post('/tutor/onboarding', [TutorOnboardingController::class, 'store']);
    Route::post('/student/onboarding', [StudentOnboardingController::class, 'store']);


    Route::get('/tutor/reviews', [ReviewController::class, 'tutorReviews']);
    Route::get('/student-profile/{id}', [StudentController::class, 'show']);
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/tutor/settings/update', [TutorProfileController::class, 'updateSettings']);
});

Route::controller(HomeController::class)->group(function () {
    Route::get('/subjects', 'getSubjects');
    Route::get('/tutors', 'getTutors');
    Route::get('/tutor/{id}','viewTutor');

});

Route::get('/tutors/find', [TutorController::class, 'findTutors']);
