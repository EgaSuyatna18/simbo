<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\MboController;
use App\Http\Controllers\OvertimeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MboController::class, 'index']);
Route::post('/mbo', [MboController::class, 'store']);
Route::delete('/mbo/{tanggal}', [MboController::class, 'destroy'])
    ->where('tanggal', '\d{4}-\d{2}-\d{2}');

Route::post('/overtime', [OvertimeController::class, 'store']);
Route::delete('/overtime/{tanggal}', [OvertimeController::class, 'destroy'])
    ->where('tanggal', '\d{4}-\d{2}-\d{2}');

Route::get('/export', ExportController::class);
