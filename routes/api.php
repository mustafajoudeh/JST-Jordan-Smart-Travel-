<?php

use Illuminate\Support\Facades\Route;
use App\Http\Resources\UserResource;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminDashboardExportController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GovernorateController;
use App\Http\Controllers\PlatformSettingController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminTripManagementController;
use App\Http\Controllers\AdminItineraryItemManagementController;
use App\Http\Controllers\AdminPaymentManagementController;

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/user', fn(\Illuminate\Http\Request $request) => new UserResource($request->user()));

    Route::get('/destinations', [DestinationController::class, 'index']);
    Route::get('/destinations/{destination}', [DestinationController::class, 'show']);

    Route::prefix('provider')
        ->middleware('role:provider')
        ->group(function () {

            Route::post('/destinations', [DestinationController::class, 'store']);

            Route::put('/destinations/{destination}', [DestinationController::class, 'update']);

            Route::patch('/destinations/{destination}', [DestinationController::class, 'update']);

            Route::delete('/destinations/{destination}', [DestinationController::class, 'destroy']);
        });

    Route::middleware('role:system_admin')
        ->get('/admin/dashboard', [AdminDashboardController::class, 'index']);

    Route::middleware('role:system_admin')
        ->get('/admin/dashboard/export', [AdminDashboardExportController::class, 'export']);

    Route::prefix('admin')->group(function () {
        Route::middleware('role:system_admin')->group(function () {
            Route::get('users', [UserController::class, 'index']);
            Route::get('users/{id}', [UserController::class, 'show']);
            Route::patch('users/{user}/status', [UserController::class, 'updateStatus']);
            Route::apiResource('providers', ProviderController::class)->only(['index', 'show']);
            Route::patch('providers/{provider}/verification-status', [ProviderController::class, 'updateVerificationStatus']);
            Route::apiResource('services', ServiceController::class)->only(['index', 'show']);
            Route::patch('services/{service}/status', [ServiceController::class, 'updateStatus']);
            Route::apiResource('activities', ActivityController::class)->only(['index', 'show']);
            Route::patch('activities/{activity}/status', [ActivityController::class, 'updateStatus']);
            Route::get('trips', [AdminTripManagementController::class, 'index']);
            Route::get('trips/{trip}', [AdminTripManagementController::class, 'show']);
            Route::get('itinerary-items', [AdminItineraryItemManagementController::class, 'index']);
            Route::get('itinerary-items/{itineraryItem}', [AdminItineraryItemManagementController::class, 'show']);
            Route::get('payments', [AdminPaymentManagementController::class, 'index']);
            Route::get('payments/{payment}', [AdminPaymentManagementController::class, 'show']);
        });

        Route::middleware('role:system_admin,content_admin')->group(function () {
            Route::apiResource('governorates', GovernorateController::class);
            Route::apiResource('categories', CategoryController::class);
            Route::patch('destinations/{destination}/status', [DestinationController::class, 'updateStatus']);
            Route::apiResource('events', EventController::class)->only(['index', 'show']);
            Route::patch('events/{event}/status', [EventController::class, 'updateStatus']);
            Route::apiResource('experiences', ExperienceController::class)->only(['index', 'show']);
            Route::patch('experiences/{experience}/status', [ExperienceController::class, 'updateStatus']);
        });

        Route::middleware('role:system_admin')
            ->apiResource('platform-settings', PlatformSettingController::class)
            ->parameters(['platform-settings' => 'setting']);
    });
});

require __DIR__ . '/auth.php';
