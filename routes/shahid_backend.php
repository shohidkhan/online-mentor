<?php

use App\Http\Controllers\Web\Backend\CMS\BannerController;
use Illuminate\Support\Facades\Route;


Route::prefix('cms')->name('admin.cms.')->group(function(){
    Route::resource('/banner',BannerController::class)->names('banner');
    Route::post('/banner/status_change/{id}',[BannerController::class,'change_status'])->name('banner.status_change');
});


