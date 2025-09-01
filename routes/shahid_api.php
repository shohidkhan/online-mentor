<?php

use App\Http\Controllers\Api\Chat\ChatController;
use App\Http\Controllers\Api\CMS\BecomeTutorPageController;
use App\Http\Controllers\Api\CMS\FindTutorPageController;
use App\Http\Controllers\Api\CMS\HomepageController;
use App\Http\Controllers\Api\Student\StudentBookLessonController;
use App\Http\Controllers\Api\Student\StudentDashboardController;
use App\Http\Controllers\Api\Student\StudentFindTutorController;
use App\Http\Controllers\Api\Student\StudentProfileController;
use App\Http\Controllers\Api\Student\StudentReviewController;
use Database\Seeders\BecomeTutorHowWorkSeeder;
use Illuminate\Support\Facades\Route;


Route::group(['middleware' => ['jwt.verify','student']], function () {
    Route::controller(StudentProfileController::class)->group(function(){
        Route::post('/student/settings/update','studentSettingsUpdate');
    });

    Route::controller(StudentBookLessonController::class)->group(function(){
        Route::post('/book-lesson','bookLesson');
        Route::post('/reschedule-lesson/{id}','rescheduleLesson');
    });
    Route::controller(StudentDashboardController::class)->group(function(){
        Route::get('/student-dashboard','studentDashboardOverview');
    });
    Route::controller(StudentReviewController::class)->group(function(){
        Route::post('/review','store');
    });

    Route::get('/lesson/{id}/join-meeting', [StudentBookLessonController::class, 'joinMeeting']);
});


Route::controller(StudentFindTutorController::class)->group(function(){
    Route::get('/tutors','index');
    Route::get('/tutors/{id}/details','tutorDetails')->middleware('jwt.verify');

    Route::get("/tutor/{id}/schedules","tutorSchedules")->middleware('jwt.verify');
    Route::get("/tutor/{tutor_profile_id}/schedule/{id}/slots","tutorScheduleSlots")->middleware('jwt.verify');
});

Route::get('/all-reviews',[StudentReviewController::class,'index']);

Route::get('/home',[HomepageController::class,'index']);
Route::get('/find-tutors',[FindTutorPageController::class,'index']);
Route::get('/become-tutors',[BecomeTutorPageController::class,'index']);





// chatting routes here
Route::controller(ChatController::class)->middleware('jwt.verify')->group(function () {
        Route::post('/send-message/{id}', 'sendMessage');
        Route::get('/chat/{id}', 'getChat');
        Route::get('/conversations', 'conversations');
});

Route::controller(StudentBookLessonController::class)->group(function(){
    Route::get('/checkout/success','checkoutSuccess')->name('checkout.success');
    Route::get('/checkout/cancel','checkoutCancel')->name('checkout.cancel');
});



