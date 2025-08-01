<?php

use App\Http\Controllers\Web\Backend\CMS\BannerController;
use App\Http\Controllers\Web\Backend\CMS\BecomeTutorHowWorkController;
use App\Http\Controllers\Web\Backend\CMS\HomeHowWorkController;
use App\Http\Controllers\Web\Backend\CMS\HomeWhyController;
use Illuminate\Support\Facades\Route;


Route::prefix('cms')->name('admin.cms.')->group(function(){
    Route::resource('/banner',BannerController::class)->names('banner');
    Route::post('/banner/status_change/{id}',[BannerController::class,'change_status'])->name('banner.status_change');


    Route::prefix('home')->name('home.')->group(function(){
        Route::resource('how-work',HomeHowWorkController::class)->names('how_work');
        Route::post('/how-work/status_change/{id}',[HomeHowWorkController::class,'change_status'])->name('how_work.status_change');
        Route::resource('why-learn-with-syntax-master',HomeWhyController::class)->names('why');
        Route::post('/why-learn-with-syntax-master/status_change/{id}',[HomeWhyController::class,'change_status'])->name('why.status_change');


        Route::resource('become-tutor-how-work',BecomeTutorHowWorkController::class)->names('become_tutor_how_work');
        Route::post('/become-tutor-how-work/status_change/{id}',[BecomeTutorHowWorkController::class,'change_status'])->name('become_tutor_how_work.status_change');


    });



});


