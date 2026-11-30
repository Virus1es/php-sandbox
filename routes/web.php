<?php

use App\Http\Controllers\CodeRoomController;
use App\Http\Controllers\ConsoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/', [ConsoleController::class, 'index'])->name('console');
    Route::post('/execute', [ConsoleController::class, 'execute'])->middleware('throttle:10,1')->name('execute');
    Route::post('/rooms', [CodeRoomController::class, 'store'])->middleware('throttle:10,1')->name('rooms.store');
    Route::get('/rooms/{room}', [CodeRoomController::class, 'show'])->name('rooms.show');
    Route::post('/rooms/{room}/sync', [CodeRoomController::class, 'sync'])
        ->middleware('throttle:240,1')->name('rooms.sync');
    Route::get('/history', [ConsoleController::class, 'history'])->name('history');
    Route::get('/history/{history}', [ConsoleController::class, 'show'])->name('history.show');
});
