<?php

use App\Http\Controllers\Api\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/security/status', [SecurityController::class, 'status'])->name('api.security.status');
});

Route::middleware(['auth', 'active', 'password.current', 'throttle:60,1'])->group(function () {
    Route::get('/me', [SecurityController::class, 'me'])->name('api.me');
});
