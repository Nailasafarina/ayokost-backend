<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/kosts', [AdminDashboardController::class, 'kosts'])->name('kosts');
    Route::post('/kosts', [AdminDashboardController::class, 'storeKost'])->name('kosts.store');
    Route::put('/kosts/{kost}', [AdminDashboardController::class, 'updateKost'])->name('kosts.update');
    Route::delete('/kosts/{kost}', [AdminDashboardController::class, 'destroyKost'])->name('kosts.destroy');

    Route::get('/bookings', [AdminDashboardController::class, 'bookings'])->name('bookings');
    Route::post('/bookings', [AdminDashboardController::class, 'storeBooking'])->name('bookings.store');
    Route::delete('/bookings/{booking}', [AdminDashboardController::class, 'destroyBooking'])->name('bookings.destroy');

    Route::get('/transactions', [AdminDashboardController::class, 'transactions'])->name('transactions');
    Route::post('/transactions/{transaction}/pay', [AdminDashboardController::class, 'markTransactionPaid'])->name('transactions.pay');

    Route::get('/shipping', [AdminDashboardController::class, 'shipping'])->name('shipping');
    Route::post('/shipping', [AdminDashboardController::class, 'storeShipping'])->name('shipping.store');

    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
});
