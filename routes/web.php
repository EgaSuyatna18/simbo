<?php

use App\Http\Controllers\GoldController;
use App\Http\Controllers\GoldPriceController;
use App\Http\Controllers\UnlockController;
use App\Http\Middleware\EnsureUnlocked;
use Illuminate\Support\Facades\Route;

Route::post('/unlock', UnlockController::class)->middleware('throttle:10,1');

Route::middleware(EnsureUnlocked::class)->group(function () {
    Route::view('/', 'index');
    Route::get('/harga-emas', GoldPriceController::class);
    Route::get('/gold', [GoldController::class, 'index']);
    Route::post('/gold', [GoldController::class, 'store']);
    Route::put('/gold/{gold}', [GoldController::class, 'update'])->whereNumber('gold');
    Route::delete('/gold/{gold}', [GoldController::class, 'destroy'])->whereNumber('gold');
});
