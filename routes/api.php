

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\Authentication\UserLoginController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PharmacyDiscoveryController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'medFinder API is running successfully.',
    ]);
});

Route::post('/register', [
    UserRegistrationController::class,
    'store',
]);

Route::post('/login', [
    UserLoginController::class,
    'store',
])->middleware('throttle:5,1');

// Public pharmacy discovery routes
Route::get('/pharmacies', [
    PharmacyDiscoveryController::class,
    'index',
]);

Route::get('/pharmacies/{id}', [
    PharmacyDiscoveryController::class,
    'show',
])->whereNumber('id');

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'role:customer,pharmacy_owner,admin',
])->group(function () {

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

    Route::get('/profile', [
        UserProfileController::class,
        'show',
    ]);

    Route::put('/profile', [
        UserProfileController::class,
        'update',
    ]);

    Route::post('/logout', [
        UserProfileController::class,
        'logout',
    ]);

    Route::get('/dashboard', [
        DashboardController::class,
        'getDashboardData',
    ]);
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'role:admin',
])->prefix('admin')->group(function () {
    // Admin endpoints.
});

/*
|--------------------------------------------------------------------------
| Pharmacy Owner Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'role:pharmacy_owner',
])->group(function () {
    // Pharmacy owner endpoints.
});
