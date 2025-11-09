<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OperatorController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TechnicalController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Middleware\CheckSuperAdmin;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Operators (SuperAdmin only)
    Route::middleware([CheckSuperAdmin::class])->group(function () {
        Route::apiResource('operators', OperatorController::class);
    });

    // Masters (JobBank)
    Route::post('/masters/{master}/transfer-to-technical', [MasterController::class, 'transferToTechnical']);
    Route::apiResource('masters', MasterController::class);

    // Clients (UyTV)
    Route::apiResource('clients', ClientController::class);

    // Reminders
    Route::apiResource('reminders', ReminderController::class);

    // Conversations
    Route::apiResource('conversations', ConversationController::class);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // SMS
    Route::post('/sms/send', [SmsController::class, 'send']);
    Route::get('/sms/logs', [SmsController::class, 'logs']);
    Route::get('/sms/template', [SmsController::class, 'template']);

    // Technical Department
    Route::prefix('technical')->group(function () {
        Route::get('/users', [TechnicalController::class, 'users']);
        Route::get('/masters', [TechnicalController::class, 'masters']);
        Route::get('/clients', [TechnicalController::class, 'clients']);
        Route::get('/notifications', [TechnicalController::class, 'notifications']);
    });
});

