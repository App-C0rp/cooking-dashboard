<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Explore\Http\Controllers\DailyIdeaController;
use Modules\Explore\Http\Controllers\ReelController;
use Modules\Explore\Http\Controllers\ShowTodayDailyIdeaController;

Route::prefix('v1')->group(function (): void {
    Route::get('daily-ideas/today', ShowTodayDailyIdeaController::class)->name('daily-ideas.today');
    Route::apiResource('daily-ideas', DailyIdeaController::class)->only('index');
    Route::apiResource('reels', ReelController::class)->only('index');
});
