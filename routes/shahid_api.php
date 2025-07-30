<?php

use App\Http\Controllers\Api\Student\StudentFindTutorController;
use Illuminate\Support\Facades\Route;


Route::group(['middleware' => ['jwt.verify','student']], function () {

    Route::controller(StudentFindTutorController::class)->group(function(){

        Route::get('/tutors','index');
        Route::get('/tutors/{id}/details','tutorDetails');
    });
});
