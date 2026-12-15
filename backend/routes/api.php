<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\PdsController;
use App\Http\Controllers\PositionController;
use App\Support\PdsCompleteness;


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/pds', [PdsController::class, 'show']);
    Route::put('/pds/page/{page}', [PdsController::class, 'savePage'])->where('page', '[1-4]');
    Route::get('/pds/status', [PdsController::class, 'status']);
     Route::get('/pds/export', [PdsController::class, 'export']);

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/admin/ping', function () {
        return response()->json(['message' => 'Admin access granted']);
    })->middleware('role:admin,super_admin');

        // Positions: Admin and Super Admin only.
    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {
        Route::apiResource('positions', PositionController::class)
            ->parameters(['positions' => 'positionItem'])
            ->whereNumber('positionItem');
    });
});

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:by-email');
Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:by-email');
Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:by-email');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:by-email');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:by-email');
Route::post('/register', [RegistrationController::class, 'register'])->middleware('throttle:by-ip');



