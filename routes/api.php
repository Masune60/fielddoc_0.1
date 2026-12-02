<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkerFotoController;
use App\Http\Controllers\Api\WorkerPkController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware(['auth:sanctum', 'role:worker'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/pk', [WorkerPkController::class, 'index'])->name('api.pk.index');
    Route::get('/pk/{pk}', [WorkerPkController::class, 'show'])->name('api.pk.show');
    Route::post('/pk/{pk}/fotos', [WorkerFotoController::class, 'store'])->name('api.pk.fotos.store');
    Route::delete('/fotos/{foto}', [WorkerFotoController::class, 'destroy'])->name('api.fotos.destroy');
});
