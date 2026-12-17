<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\PdsController;
use App\Http\Controllers\PositionController;
use App\Support\PdsCompleteness;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\UserManagementController;


Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

    //Users
    Route::get('/pds', [PdsController::class, 'show']);
    Route::put('/pds/page/{page}', [PdsController::class, 'savePage'])->where('page', '[1-4]');
    Route::get('/pds/status', [PdsController::class, 'status']);
    Route::get('/pds/export', [PdsController::class, 'export']);

    Route::get('/appointment', [AppointmentController::class, 'mine']);
    Route::get('/appointment/export', [AppointmentController::class, 'exportMine']);


    //Admin and Super Admin only.
    Route::get('/admin/ping', function () {
        return response()->json(['message' => 'Admin access granted']);
    })->middleware('role:admin,super_admin');
    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {
        Route::get('positions/{positionItem}/export', [PositionController::class, 'export'])->whereNumber('positionItem');
        Route::apiResource('positions', PositionController::class)
            ->parameters(['positions' => 'positionItem'])
            ->whereNumber('positionItem');

    // Employees (8a to 8e)
    Route::get('employees', [EmployeeController::class, 'index']);
    Route::post('employees', [EmployeeController::class, 'store']);
    Route::get('employees/{pds}', [EmployeeController::class, 'show'])->whereNumber('pds');
    Route::patch('employees/{pds}', [EmployeeController::class, 'update'])->whereNumber('pds');
    Route::delete('employees/{pds}', [EmployeeController::class, 'destroy'])->whereNumber('pds');
    Route::post('employees/{pds}/restore', [EmployeeController::class, 'restore'])->whereNumber('pds');
    Route::get('employees/{pds}/export', [EmployeeController::class, 'export'])->whereNumber('pds');
    Route::put('employees/{pds}/page/{page}', [EmployeeController::class, 'savePage'])
        ->whereNumber('pds')->where('page', '[1-4]');
    Route::get('archive', [EmployeeController::class, 'archive']);

    Route::get('appointments', [AppointmentController::class, 'index']);
    Route::post('appointments', [AppointmentController::class, 'store']);
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->whereNumber('appointment');
    });

    // Super Admin only: account management (Admin and Super Admin accounts; lists every account).
    Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {
        Route::get('users', [UserManagementController::class, 'index']);
        Route::post('users', [UserManagementController::class, 'store']);
        Route::get('users/{user}', [UserManagementController::class, 'show'])->whereNumber('user');
        Route::patch('users/{user}', [UserManagementController::class, 'update'])->whereNumber('user');
        Route::post('users/{user}/deactivate', [UserManagementController::class, 'deactivate'])->whereNumber('user');
        Route::post('users/{user}/reactivate', [UserManagementController::class, 'reactivate'])->whereNumber('user');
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



