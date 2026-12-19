<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KostController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ShippingController;
use Illuminate\Support\Facades\Route;

// Auth (Public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/firebase-sync', [AuthController::class, 'firebaseSync']);
});

// Midtrans Webhook & Sandbox Simulator (Public)
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);
Route::match(['get', 'post'], '/payments/{orderId}/simulate-pay', [PaymentController::class, 'simulatePay']);

// Public/Demo-accessible endpoints (also accept Bearer token if authenticated)
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::apiResource('kosts', KostController::class);
Route::apiResource('bookings', BookingController::class);

Route::get('/transactions', [PaymentController::class, 'index']);
Route::post('/payments/create', [PaymentController::class, 'create']);

Route::prefix('shipping')->group(function () {
    Route::get('/cities', [ShippingController::class, 'cities']);
    Route::post('/cost', [ShippingController::class, 'calculateCost']);
    Route::get('/orders', [ShippingController::class, 'orders']);
    Route::post('/orders', [ShippingController::class, 'storeOrder']);
});

Route::get('/notifications', [NotificationController::class, 'index']);
Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

// Protected Auth endpoints (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/fcm-token', [AuthController::class, 'updateFcmToken']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});
