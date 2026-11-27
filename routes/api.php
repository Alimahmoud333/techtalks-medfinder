<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\Authentication\UserLoginController;


Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'medFinder API is running successfullyyyyy',
    ]);
});


Route::post('/register', [UserRegistrationController::class, 'store']);
// Throttled: the api middleware group applies no rate limit of its own in
// Laravel 12, and a login endpoint is the obvious brute-force target.
Route::post('/login', [UserLoginController::class, 'store'])
    ->middleware('throttle:5,1');
