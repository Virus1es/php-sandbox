<?php

use App\Http\Controllers\ConsoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/', [ConsoleController::class, 'index'])->name('console');
    Route::post('/execute', [ConsoleController::class, 'execute'])->middleware('throttle:10,1')->name('execute');
    Route::get('/history', [ConsoleController::class, 'history'])->name('history');
    Route::get('/history/{history}', [ConsoleController::class, 'show'])->name('history.show');
});
