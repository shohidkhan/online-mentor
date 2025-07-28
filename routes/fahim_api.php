<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TutorOnboardingController;
use App\Http\Controllers\Api\StudentOnboardingController;


// OnBoarding API
Route::post('/tutor/onboarding', [TutorOnboardingController::class, 'store']);
Route::post('/student/onboarding', [StudentOnboardingController::class, 'store']);





