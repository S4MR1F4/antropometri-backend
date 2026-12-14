<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\LogController;
use App\Http\Controllers\Api\MeasurementController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded within a "api" middleware group. Enjoy building your API!
|
| Per 07_api_specification.md and 09_security_access.md
|
*/

// Public routes (no authentication required)
Route::get('/health', [\App\Http\Controllers\HealthController::class, 'check']);
Route::get('/version/check', [\App\Http\Controllers\Api\VersionController::class, 'check']);
Route::get('/public/coverage-stats', [\App\Http\Controllers\LandingPageController::class, 'statsApi'])->middleware('throttle:60,1');

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
});

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {

    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/update-profile', [AuthController::class, 'updateProfile']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
    });

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);

    // Subjects CRUD
    Route::post('subjects/{subject}/reset-pregnancy', [SubjectController::class, 'resetPregnancy']);
    Route::post('subjects/{subject}/restore', [SubjectController::class, 'restore'])->withTrashed();
    Route::apiResource('subjects', SubjectController::class)->withTrashed(['show', 'update']);

    // Measurements & Collaboration
    Route::get('/collaboration/stats', [MeasurementController::class, 'collaborationStats']);
    Route::post('/measurements/{id}/restore', [MeasurementController::class, 'restore']);
    Route::get('/measurements/grouped', [MeasurementController::class, 'groupedHistory']);
    Route::get('/measurements', [MeasurementController::class, 'history']);
    Route::apiResource('subjects.measurements', MeasurementController::class)
        ->withTrashed(['index'])
        ->shallow();

    // Offline Sync (authenticated users)
    Route::post('/sync/measurements', [SyncController::class, 'syncMeasurements']);

    // Exports (Authenticated)
    Route::prefix('export')->group(function () {
        Route::get('/excel', [ExportController::class, 'exportExcel']);
        Route::get('/pdf', [ExportController::class, 'exportPdf']);
    });

    // Imports (Authenticated — admin & petugas)
    Route::post('/import/measurements', [\App\Http\Controllers\Api\ImportController::class, 'importMeasurements']);

    Route::get('/activity-logs', [LogController::class, 'index']);
    Route::post('/activity-logs/client', [LogController::class, 'storeClientLog']);

    // Admin only routes
    Route::middleware(['admin'])->prefix('admin')->group(function () {
        // User management
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser']);
        Route::post('/users/{user}/reset-password', [AdminController::class, 'resetPassword']);

        // Statistics & Scheduled/On-Demand Email Reports
        Route::get('/statistics', [AdminController::class, 'statistics']);
        Route::post('/reports/send-email', [AdminController::class, 'sendSummaryReport'])->middleware('throttle:5,1');


    });
});
