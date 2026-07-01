<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\FileUploadController;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/google', [AuthController::class, 'google']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::put('/users/fcm-token', [AuthController::class, 'updateFcmToken']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/upload/avatar', [FileUploadController::class, 'uploadAvatar']);

    // Resident Routes
    Route::middleware('role:resident')->group(function () {
        Route::get('/complaints', [ResidentController::class, 'complaints']);
        Route::post('/complaints', [ResidentController::class, 'createComplaint']);
        Route::post('/complaints/voice', [App\Http\Controllers\AiController::class, 'createVoiceComplaint']);
        Route::get('/complaints/{id}', [ResidentController::class, 'showComplaint']);
        Route::post('/complaints/{id}/rate', [ResidentController::class, 'rateComplaint']);
        
        Route::get('/payments', [ResidentController::class, 'payments']);
        // Razorpay Payment Routes
        Route::post('/payments/{id}/create-order', [App\Http\Controllers\PaymentController::class, 'createOrder']);
        Route::post('/payments/{id}/verify', [App\Http\Controllers\PaymentController::class, 'verifyPayment']);
        Route::get('/payments/{id}/receipt', [App\Http\Controllers\PaymentController::class, 'downloadReceipt']);
        
        Route::get('/visitors/pending', [ResidentController::class, 'pendingVisitors']);
        Route::post('/visitors/{id}/approve', [ResidentController::class, 'approveVisitor']);
        Route::post('/visitors/{id}/reject', [ResidentController::class, 'rejectVisitor']);
        
        Route::post('/guest-passes', [ResidentController::class, 'createGuestPass']);
        
        Route::get('/announcements', [ResidentController::class, 'announcements']);
        Route::get('/events', [ResidentController::class, 'events']);
        Route::post('/events/{id}/register', [ResidentController::class, 'registerEvent']);
        
        Route::get('/payments', [ResidentController::class, 'payments']);
        Route::post('/sos', [ResidentController::class, 'raiseSos']);
    });

    // Admin Routes
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/complaints', [AdminController::class, 'complaints']);
        Route::post('/complaints/{id}/assign', [AdminController::class, 'assignComplaint']);
        Route::get('/residents', [AdminController::class, 'residents']);
        Route::post('/residents/{id}/approve', [AdminController::class, 'approveResident']);
        Route::post('/announcements', [AdminController::class, 'createAnnouncement']);
        Route::post('/events', [AdminController::class, 'createEvent']);
        Route::get('/payments', [AdminController::class, 'payments']);
        Route::get('/reports', [AdminController::class, 'reports']);
    });

    // Security Routes
    Route::middleware('role:security')->prefix('security')->group(function () {
        Route::post('/visitors', [SecurityController::class, 'logVisitor']);
        Route::post('/visitors/voice', [App\Http\Controllers\AiController::class, 'createVoiceVisitor']);
        Route::get('/visitors/history', [SecurityController::class, 'visitorHistory']);
        Route::post('/guest-passes/verify', [SecurityController::class, 'verifyGuestPass']);
        Route::post('/sos/{id}/acknowledge', [SecurityController::class, 'acknowledgeSos']);
    });

    // Worker Routes
    Route::middleware('role:worker')->prefix('worker')->group(function () {
        Route::get('/tasks', [WorkerController::class, 'tasks']);
        Route::post('/tasks/{id}/status', [WorkerController::class, 'updateStatus']);
        Route::post('/tasks/{id}/photo', [WorkerController::class, 'uploadPhoto']);
    });

    // AI Core Routes
    Route::prefix('ai')->group(function () {
        Route::post('/transcribe', [App\Http\Controllers\AiController::class, 'transcribe']);
        Route::post('/parse-complaint', [App\Http\Controllers\AiController::class, 'parseComplaint']);
        Route::post('/parse-visitor', [App\Http\Controllers\AiController::class, 'parseVisitor']);
        Route::post('/chat', [App\Http\Controllers\AiController::class, 'chat']);
        Route::post('/categorize', [App\Http\Controllers\AiController::class, 'categorizeText']);
    });
});

Route::post('/webhooks/razorpay', [App\Http\Controllers\PaymentController::class, 'handleWebhook']);