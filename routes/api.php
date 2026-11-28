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
        });

        Route::middleware('role:system_admin,content_admin')->group(function () {
            Route::apiResource('governorates', GovernorateController::class);
            Route::apiResource('categories', CategoryController::class);
            Route::patch('destinations/{destination}/status', [DestinationController::class, 'updateStatus']);
        });

        Route::middleware('role:system_admin')
            ->apiResource('platform-settings', PlatformSettingController::class)
            ->parameters(['platform-settings' => 'setting']);
    });
});

require __DIR__ . '/auth.php';
