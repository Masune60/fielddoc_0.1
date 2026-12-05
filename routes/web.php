<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportZipController;
use App\Http\Controllers\FotoDokumentasiController;
use App\Http\Controllers\KhsController;
use App\Http\Controllers\KrController;
use App\Http\Controllers\PkController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TahapPenagihanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('permission:manage profile')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    Route::resource('users', UserController::class)->middleware('permission:manage users');

    Route::resource('khs', KhsController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('permission:manage khs');
    Route::resource('khs', KhsController::class)
        ->only(['index', 'show'])
        ->middleware('permission:view khs');

    Route::resource('kr', KrController::class)
        ->except(['index', 'show'])
        ->middleware('permission:manage kr');
    Route::resource('kr', KrController::class)
        ->only(['index', 'show'])
        ->middleware('permission:view kr');

    Route::resource('tahap', TahapPenagihanController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('permission:manage tahap');
    Route::resource('tahap', TahapPenagihanController::class)
        ->only(['index', 'show'])
        ->middleware('permission:view tahap');
    Route::patch('/tahap/{tahap}/lock', [TahapPenagihanController::class, 'lock'])
        ->name('tahap.lock')
        ->middleware('permission:lock tahap');

    Route::resource('pk', PkController::class)
        ->only(['create', 'store'])
        ->middleware('permission:create pk');
    Route::resource('pk', PkController::class)
        ->only(['edit', 'update', 'destroy'])
        ->middleware('permission:edit pk');
    Route::resource('pk', PkController::class)
        ->only(['index'])
        ->middleware('permission:view pk');
    Route::resource('pk', PkController::class)
        ->only(['show'])
        ->middleware('permission:view pk details');
    Route::patch('/pk/{pk}/status', [PkController::class, 'updateStatus'])
        ->name('pk.status')
        ->middleware('permission:edit pk');

    Route::post('/pk/{pk}/foto', [FotoDokumentasiController::class, 'store'])
        ->name('foto.store')
        ->middleware('permission:upload foto');
    Route::get('/foto/{foto}/view', [FotoDokumentasiController::class, 'show'])
        ->name('foto.view')
        ->middleware('permission:view foto');
    Route::patch('/foto/{foto}/verify', [FotoDokumentasiController::class, 'verify'])
        ->name('foto.verify')
        ->middleware('permission:verify foto');
    Route::delete('/foto/{foto}', [FotoDokumentasiController::class, 'destroy'])
        ->name('foto.destroy')
        ->middleware('permission:delete foto');

    Route::get('/tahap/{tahap}/export', [ExportZipController::class, 'download'])
        ->name('tahap.export')
        ->middleware('permission:export zip');
});

require __DIR__.'/auth.php';
