<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FlagController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KillSwitchController;
use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', HomeController::class)->name('home');
    Route::get('/playground', [HomeController::class, 'playground'])->name('playground');
    Route::get('/flags/me', [HomeController::class, 'mine'])->name('flags.me');

    Route::post('/flags/preview', PreviewController::class)->name('flags.preview');
    Route::put('/flags/{flag}/kill-switch', [KillSwitchController::class, 'update'])->name('flags.kill-switch');
    Route::resource('flags', FlagController::class)->except('show');
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});
