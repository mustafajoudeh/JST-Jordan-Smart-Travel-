<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/admin/dashboard', 'dashboard.index')->name('admin.dashboard');
Route::view('/admin/destinations', 'dashboard.management.destinations.index')->name('admin.destinations');
Route::view('/admin/events', 'dashboard.management.events.index')->name('admin.events');
Route::view('/admin/experiences', 'dashboard.management.experiences.index')->name('admin.experiences');
Route::view('/admin/activities', 'dashboard.management.activities.index')->name('admin.activities');
Route::view('/admin/trips', 'dashboard.management.trips.index')->name('admin.trips');
Route::view('/admin/itinerary-items', 'dashboard.management.itinerary-items.index')->name('admin.itinerary-items');
Route::view('/admin/payments', 'dashboard.management.payments.index')->name('admin.payments');
Route::view('/admin/users', 'dashboard.management.users.index')->name('admin.users');
Route::view('/admin/providers', 'dashboard.management.providers.index')->name('admin.providers');
Route::view('/admin/services', 'dashboard.management.services.index')->name('admin.services');
Route::view('/admin/governorates', 'dashboard.management.governorates.index')->name('admin.governorates');
Route::view('/admin/categories', 'dashboard.management.categories.index')->name('admin.categories');
Route::view('/admin/platform-settings', 'dashboard.management.platform-settings.index')->name('admin.platform-settings');
Route::view('/workspace', 'auth.workspace')->name('workspace');

Route::middleware(['auth:sanctum', 'active', 'role:system_admin'])->group(function () {
    Route::get('/users', [App\Http\Controllers\UserController::class, 'index']);
    Route::get('/users/{id}', [App\Http\Controllers\UserController::class, 'show']);
    Route::post('/users', [App\Http\Controllers\UserController::class, 'store']);
});
