<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Recipe\Http\Controllers\DishTypeController;
use Modules\Recipe\Http\Controllers\RecipeController;
use Modules\Recipe\Http\Controllers\ShowTodayCarouselController;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('recipes', RecipeController::class)->only(['index', 'show']);
    Route::apiResource('dish-types', DishTypeController::class)->only(['index']);
    Route::get('carousel', ShowTodayCarouselController::class)->name('carousel.show');
});
