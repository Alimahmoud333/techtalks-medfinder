<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\Authentication\UserLoginController;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'medFinder API is running successfully.',
    ]);
});

// Public routes
Route::post('/register', [UserRegistrationController::class, 'store']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

});


Route::post('/register', [UserRegistrationController::class, 'store']);
Route::post('/login', [UserLoginController::class, 'store'])
    ->middleware('throttle:5,1');