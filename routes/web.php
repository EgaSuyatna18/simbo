<?php

use App\Http\Controllers\ChartSettingController;
use App\Http\Controllers\GoldController;
use App\Http\Controllers\GoldPriceController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\MerekController;
use App\Http\Controllers\UnlockController;
use App\Http\Controllers\WebAuthnController;
use App\Http\Middleware\EnsureUnlocked;
use Illuminate\Support\Facades\Route;

Route::post('/unlock', UnlockController::class)->middleware('throttle:10,1');
Route::post('/unlock/webauthn/options', [WebAuthnController::class, 'assertionOptions'])->middleware('throttle:10,1');
Route::post('/unlock/webauthn', [WebAuthnController::class, 'verifyAssertion'])->middleware('throttle:10,1');

Route::middleware(EnsureUnlocked::class)->group(function () {
    Route::view('/', 'index');
    Route::get('/harga-emas', GoldPriceController::class);
    Route::get('/gold', [GoldController::class, 'index']);
    Route::post('/gold', [GoldController::class, 'store']);
    Route::put('/gold/{gold}', [GoldController::class, 'update'])->whereNumber('gold');
    Route::delete('/gold/{gold}', [GoldController::class, 'destroy'])->whereNumber('gold');

    Route::get('/merek', [MerekController::class, 'index']);
    Route::post('/merek', [MerekController::class, 'store']);
    Route::put('/merek/{merek}', [MerekController::class, 'update'])->whereNumber('merek');
    Route::delete('/merek/{merek}', [MerekController::class, 'destroy'])->whereNumber('merek');

    Route::get('/chart-settings', [ChartSettingController::class, 'index']);
    Route::put('/chart-settings', [ChartSettingController::class, 'update']);

    Route::post('/webauthn/register/options', [WebAuthnController::class, 'registrationOptions']);
    Route::post('/webauthn/register', [WebAuthnController::class, 'register']);
    Route::delete('/webauthn/{credentialId}', [WebAuthnController::class, 'destroy'])
        ->where('credentialId', '[A-Za-z0-9\-_]+');

    Route::post('/logout', LogoutController::class);
});
