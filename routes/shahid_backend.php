<?php

use App\Http\Controllers\Web\Backend\CMS\BannerController;
use App\Http\Controllers\Web\Backend\CMS\BecomeTutorHowWorkController;
use App\Http\Controllers\Web\Backend\CMS\HomeBecomeTeacherController;
use App\Http\Controllers\Web\Backend\CMS\HomeHowWorkController;
use App\Http\Controllers\Web\Backend\CMS\HomeSubjectController;
use App\Http\Controllers\Web\Backend\CMS\HomeWhyController;
use App\Http\Controllers\Web\Backend\CMS\HowLessonWorkController;
use App\Http\Controllers\Web\Backend\CMS\TeachWithSyntaxController;
use App\Http\Controllers\Web\Backend\CMS\TutorEarnMoney;
use App\Http\Controllers\Web\Backend\CMS\TutorEarnMoneyController;
use App\Http\Controllers\Web\Backend\CMS\TutorFromWorldController;
use App\Http\Controllers\Web\Backend\Subject\SubjectController;
use Illuminate\Support\Facades\Route;


Route::prefix('cms')->name('cms.')->group(function(){
    Route::resource('/banner',BannerController::class)->names('banner');
    Route::post('/banner/status_change/{id}',[BannerController::class,'change_status'])->name('banner.status_change');


    Route::prefix('home')->name('home.')->group(function(){
        Route::resource('how-work',HomeHowWorkController::class)->names('how_work');
        Route::post('/how-work/status_change/{id}',[HomeHowWorkController::class,'change_status'])->name('how_work.status_change');

        Route::get('/become-teacher',[HomeBecomeTeacherController::class,'index'])->name('become_teacher.index');
        Route::post('/update-become-teacher',[HomeBecomeTeacherController::class,'update'])->name('become_teacher.update');

        Route::get('/tutor-from-world',[TutorFromWorldController::class,'index'])->name('tutor_from_world.index');
        Route::post('/update-tutor-from-world',[TutorFromWorldController::class,'update'])->name('tutor_from_world.update');

        Route::get('/home-subject',[HomeSubjectController::class,'index'])->name('home_subject.index');
        Route::post('/update-home-subject',[HomeSubjectController::class,'update'])->name('home_subject.update');

        Route::get('/tutor-earn-money',[TutorEarnMoneyController::class,'index'])->name('tutor_earn_money.index');
        Route::post('/update-tutor-earn-money',[TutorEarnMoneyController::class,'update'])->name('tutor_earn_money.update');

        Route::post('/become-teacher/status_change/{id}',[HomeBecomeTeacherController::class,'change_status'])->name('become_teacher.status_change');

        Route::resource('why-learn-with-syntax-master',HomeWhyController::class)->names('why');
        Route::post('/why-learn-with-syntax-master/status_change/{id}',[HomeWhyController::class,'change_status'])->name('why.status_change');

        Route::resource('become-tutor-how-work',BecomeTutorHowWorkController::class)->names('become_tutor_how_work');
        Route::post('/become-tutor-how-work/status_change/{id}',[BecomeTutorHowWorkController::class,'change_status'])->name('become_tutor_how_work.status_change');

        Route::resource('how-lesson-work',HowLessonWorkController::class)->names('how_lesson_work');
        Route::post('/how-lesson-work/status_change/{id}',[HowLessonWorkController::class,'change_status'])->name('how_lesson_work.status_change');
        Route::post('/update-how-lesson-work',[HowLessonWorkController::class,'updateHowLessonWork'])->name('update_how_lesson_work.updateHowLessonWork');

        Route::resource('teach-with-syntax',TeachWithSyntaxController::class)->names('teach_with_syntax');
        Route::post('/teach-with-syntax/status_change/{id}',[TeachWithSyntaxController::class,'change_status'])->name('teach_with_syntax.status_change');
        Route::post('/update-teach-with-syntax',[TeachWithSyntaxController::class,'updateTeachWithSyntax'])->name('update_teach_with_syntax.updateTeachWithSyntax');
    });



});

// Route::


Route::resource('/subject',SubjectController::class)->names('subject');