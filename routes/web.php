<?php

use App\Http\Controllers\InequalityController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InequalityController::class, 'index'])->name('home');

Route::prefix('api')->name('api.')->group(function () {
    Route::post('/solve', [InequalityController::class, 'solve'])->name('solve');
    Route::post('/parse', [InequalityController::class, 'parse'])->name('parse');

    // Histories CRUD
    Route::get('/histories', [InequalityController::class, 'historiesIndex'])->name('histories.index');
    Route::post('/histories', [InequalityController::class, 'storeHistory'])->name('histories.store');
    Route::delete('/histories/{history}', [InequalityController::class, 'destroyHistory'])->name('histories.destroy');
    Route::delete('/histories', [InequalityController::class, 'clearHistories'])->name('histories.clear');
});
