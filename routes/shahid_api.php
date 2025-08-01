<?php

use App\Http\Controllers\Api\Student\StudentBookLessonController;
use App\Http\Controllers\Api\Student\StudentDashboardController;
use App\Http\Controllers\Api\Student\StudentFindTutorController;
use App\Http\Controllers\Api\Student\StudentProfileController;
use App\Http\Controllers\Api\Student\StudentReviewController;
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
});


Route::controller(StudentFindTutorController::class)->group(function(){
    Route::get('/tutors','index');
    Route::get('/tutors/{id}/details','tutorDetails');

    Route::get("/tutor/{id}/schedules","tutorSchedules");
    Route::get("/tutor/{tutor_profile_id}/schedule/{id}/slots","tutorScheduleSlots");
});

Route::get('/all-reviews',[StudentReviewController::class,'index']);
