
<?php

use App\Http\Controllers\Api\Admin\AdminMedicineController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\PharmacyRegistrationReviewController;
use App\Http\Controllers\Api\Authentication\UserLoginController;
use App\Http\Controllers\Api\Authentication\UserRegistrationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MedicineDiscoveryController;
use App\Http\Controllers\Api\Pharmacy\PharmacyInventoryController;
use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController;
use App\Http\Controllers\Api\PharmacyDiscoveryController;
use App\Http\Controllers\Api\StockInquiryController;
use App\Http\Controllers\Api\StockInquiryResponseController;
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

// Public pharmacy discovery routes

Route::get('/medicines', [
    MedicineDiscoveryController::class,
    'index',
]);

Route::get('/medicines/{id}', [
    MedicineDiscoveryController::class,
    'show',
])->whereNumber('id');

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
| Customer Routes
|--------------------------------------------------------------------------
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

    // Stock Inquiries

    Route::post('/stock-inquiries', [
        StockInquiryController::class,
        'store',
    ]);

    Route::get('/stock-inquiries', [
        StockInquiryController::class,
        'index',
    ]);

    Route::get('/stock-inquiries/{id}', [
        StockInquiryController::class,
        'show',
    ])->whereNumber('id');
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

    // Pharmacy Registration Management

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

    // Admin User Management

    Route::get('/users', [
        AdminUserController::class,
        'index',
    ]);

    Route::post('/users', [
        AdminUserController::class,
        'store',
    ]);

    Route::get('/users/{id}', [
        AdminUserController::class,
        'show',
    ])->whereNumber('id');

    Route::put('/users/{id}', [
        AdminUserController::class,
        'update',
    ])->whereNumber('id');

    Route::patch('/users/{id}', [
        AdminUserController::class,
        'update',
    ])->whereNumber('id');

    Route::delete('/users/{id}', [
        AdminUserController::class,
        'destroy',
    ])->whereNumber('id');

    // Admin Medicine Management

    Route::get('/medicines', [
        AdminMedicineController::class,
        'index',
    ]);

    Route::post('/medicines', [
        AdminMedicineController::class,
        'store',
    ]);

    Route::get('/medicines/{id}', [
        AdminMedicineController::class,
        'show',
    ])->whereNumber('id');

    Route::put('/medicines/{id}', [
        AdminMedicineController::class,
        'update',
    ])->whereNumber('id');

    Route::patch('/medicines/{id}', [
        AdminMedicineController::class,
        'update',
    ])->whereNumber('id');

    Route::delete('/medicines/{id}', [
        AdminMedicineController::class,
        'destroy',
    ])->whereNumber('id');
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

    Route::get('/pharmacy/inventory', [
        PharmacyInventoryController::class,
        'index',
    ]);

    Route::post('/pharmacies/{pharmacy}/medicines', [
        PharmacyInventoryController::class,
        'store',
    ])->whereNumber('pharmacy');

    Route::patch('/pharmacies/{pharmacy}/medicines/{medicine}/stock', [
        PharmacyInventoryController::class,
        'updateStock',
    ])->whereNumber('pharmacy')
        ->whereNumber('medicine');

    // Stock Inquiry Responses

    Route::get('/pharmacy/stock-inquiries', [
        StockInquiryResponseController::class,
        'index',
    ]);

    Route::patch('/pharmacy/stock-inquiries/{id}/respond', [
        StockInquiryResponseController::class,
        'respond',
    ])->whereNumber('id');
});
