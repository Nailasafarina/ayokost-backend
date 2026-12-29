<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\KostController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ShippingController;
use Illuminate\Support\Facades\Route;

// Auth (Public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/firebase-sync', [AuthController::class, 'firebaseSync']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Midtrans Webhook & Sandbox Simulator (Public)
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);
Route::match(['get', 'post'], '/payments/{orderId}/simulate-pay', [PaymentController::class, 'simulatePay']);

// Public/Demo-accessible endpoints (also accept Bearer token if authenticated)
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::apiResource('kosts', KostController::class);
Route::get('/kosts/{id}/reviews', [ReviewController::class, 'indexByKost']);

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

// Chat (Voice upload + Persisted MySQL messages)
Route::post('/chat/upload-voice', [ChatController::class, 'uploadVoice']);
Route::get('/chats', [ChatController::class, 'index']);
Route::get('/chats/{tenantName}', [ChatController::class, 'messages']);
Route::post('/chats', [ChatController::class, 'store']);

// Owner Reviews listing & reply
Route::get('/reviews', [ReviewController::class, 'index']);
Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply']);

// Protected Auth endpoints (Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/fcm-token', [AuthController::class, 'updateFcmToken']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/kosts/{kost}/like', [FavoriteController::class, 'toggle']);
    Route::post('/favorites/{kost}/toggle', [FavoriteController::class, 'toggle']);

    Route::get('/reviews/my', [ReviewController::class, 'myReviews']);
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);

    Route::get('/bookings/my', [BookingController::class, 'myBookings']);
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::post('/bookings/{id}/pay', [BookingController::class, 'pay']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
});

Route::apiResource('bookings', BookingController::class)->only(['show', 'update', 'destroy']);
