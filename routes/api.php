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

// Protected routes (any authenticated user with a supported role)
Route::middleware(['auth:sanctum', 'role:customer,pharmacy_owner,pharmacy_staff,admin'])->group(function () {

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

/*
|--------------------------------------------------------------------------
| Role-protected route groups (how the team should register new routes)
|--------------------------------------------------------------------------
|
| Role check only ("what kind of user is this?"). 401 = not authenticated,
| 403 = authenticated but the role is not allowed:
|
|   Route::middleware(['auth:sanctum', 'role:customer'])->group(...);
|   Route::middleware(['auth:sanctum', 'role:pharmacy_owner'])->group(...);
|   Route::middleware(['auth:sanctum', 'role:pharmacy_owner,pharmacy_staff'])->group(...);
|   Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(...);
|
| Role check + resource ownership ("does this pharmacy belong to this user?").
| The route needs a {pharmacy} parameter:
|
|   Route::middleware(['auth:sanctum', 'role:pharmacy_owner,pharmacy_staff', 'pharmacy.access'])
|       ->get('/pharmacies/{pharmacy}/inquiries', ...);
|
*/

Route::post('/register', [UserRegistrationController::class, 'store']);

Route::post('/login', [UserLoginController::class, 'store'])
    ->middleware('throttle:5,1');