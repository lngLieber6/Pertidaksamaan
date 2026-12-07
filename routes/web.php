<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InequalityController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InequalityController::class, 'index'])->name('home');

// Authentication & Email Verification
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [AuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Inequality Solver & Personal History API
Route::prefix('api')->name('api.')->group(function () {
    Route::post('/solve', [InequalityController::class, 'solve'])->name('solve');
    Route::post('/parse', [InequalityController::class, 'parse'])->name('parse');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/histories', [InequalityController::class, 'historiesIndex'])->name('histories.index');
        Route::post('/histories', [InequalityController::class, 'storeHistory'])->name('histories.store');
        Route::delete('/histories/{history}', [InequalityController::class, 'destroyHistory'])->name('histories.destroy');
        Route::delete('/histories', [InequalityController::class, 'clearHistories'])->name('histories.clear');
    });
});
