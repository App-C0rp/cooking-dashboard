<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\CreateGuestController;
use Modules\User\Http\Controllers\RegisterController;
use Modules\User\Http\Controllers\SendOneTimePasswordController;
use Modules\User\Http\Controllers\ShowCurrentUserController;
use Modules\User\Http\Controllers\SignInController;
use Modules\User\Http\Controllers\SignOutController;

Route::prefix('v1/auth')->name('auth.')->group(function (): void {
    Route::post('guest', CreateGuestController::class)->middleware('throttle:user-auth')->name('guest');
    Route::post('otp', SendOneTimePasswordController::class)->middleware('throttle:user-otp')->name('otp');
    Route::post('register', RegisterController::class)->middleware('throttle:user-auth')->name('register');
    Route::post('sign-in', SignInController::class)->middleware('throttle:user-auth')->name('sign-in');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', ShowCurrentUserController::class)->name('me');
        Route::post('sign-out', SignOutController::class)->name('sign-out');
    });
});
