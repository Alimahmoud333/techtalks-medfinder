
   



<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\Authentication\UserLoginController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\DashboardController;
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'medFinder API is running successfully.',
    ]);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

    Route::get('/profile', [UserProfileController::class, 'show']);

    Route::put('/profile', [UserProfileController::class, 'update']);

    Route::post('/logout', [UserProfileController::class, 'logout']);

     Route::get('/dashboard', [DashboardController::class, 'getDashboardData']);
});

Route::post('/register', [UserRegistrationController::class, 'store']);

Route::post('/login', [UserLoginController::class, 'store'])
    ->middleware('throttle:5,1');

