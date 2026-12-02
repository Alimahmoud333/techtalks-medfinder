<?php

use App\Http\Controllers\Api\Admin\PharmacyRegistrationReviewController;
use App\Http\Controllers\Api\Authentication\UserLoginController;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController;
use App\Http\Controllers\Api\UserProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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


/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
|
| These routes are available to authenticated users with one of
| the supported roles:
|
| customer
| pharmacy_owner
| admin
|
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
| Customer Routes
|--------------------------------------------------------------------------
|
| Customer-only endpoints. These are separate from the Protected group above
| because that group admits all three roles, while applying to register a
| pharmacy is something only a customer does.
|
*/

Route::middleware([
    'auth:sanctum',
    'role:customer',
])->group(function () {

    Route::post('/pharmacy-registration-requests', [
        PharmacyRegistrationRequestController::class,
        'store',
    ]);

    Route::get('/pharmacy-registration-requests', [
        PharmacyRegistrationRequestController::class,
        'index',
    ]);

    Route::get('/pharmacy-registration-requests/{id}', [
        PharmacyRegistrationRequestController::class,
        'show',
    ])->whereNumber('id');
});


/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Add admin-only endpoints inside this group.
|
*/

Route::middleware([
    'auth:sanctum',
    'role:admin',
])->prefix('admin')->group(function () {

    Route::get('/pharmacy-registration-requests', [
        PharmacyRegistrationReviewController::class,
        'index',
    ]);

    Route::post('/pharmacy-registration-requests/{id}/approve', [
        PharmacyRegistrationReviewController::class,
        'approve',
    ])->whereNumber('id');

    Route::post('/pharmacy-registration-requests/{id}/reject', [
        PharmacyRegistrationReviewController::class,
        'reject',
    ])->whereNumber('id');

    Route::get('/pharmacy-registration-requests/{id}/license', [
        PharmacyRegistrationReviewController::class,
        'license',
    ])->whereNumber('id');
});


/*
|--------------------------------------------------------------------------
| Pharmacy Owner Routes
|--------------------------------------------------------------------------
|
| Pharmacy owners can access only their own pharmacy resources.
| Every pharmacy-specific route must use the pharmacy.access middleware.
|
*/

Route::middleware([
    'auth:sanctum',
    'role:pharmacy_owner',
])->group(function () {

    // Pharmacy owner endpoints will be added here.
});