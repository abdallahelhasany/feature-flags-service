<?php

use App\Http\Controllers\Api\EvaluateController;
use App\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:240,1', AuthenticateApiKey::class])
    ->post('/v1/evaluate', EvaluateController::class)
    ->name('api.evaluate');
