<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;


Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'medFinder API is running successfullyyyyy',
    ]);
});


Route::post('/register', [UserRegistrationController::class, 'store']);