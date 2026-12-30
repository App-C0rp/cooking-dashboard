<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Recipe\Http\Controllers\DishTypeController;
use Modules\Recipe\Http\Controllers\FavoriteController;
use Modules\Recipe\Http\Controllers\MealController;
use Modules\Recipe\Http\Controllers\RecipeController;
use Modules\Recipe\Http\Controllers\ShowTodayCarouselController;
use Modules\Recipe\Http\Controllers\TagController;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('recipes', RecipeController::class)->only(['index', 'show']);
    Route::apiResource('dish-types', DishTypeController::class)->only(['index']);
    Route::apiResource('meals', MealController::class)->only(['index']);
    Route::apiResource('tags', TagController::class)->only(['index']);
    Route::get('carousel', ShowTodayCarouselController::class)->name('carousel.show');
    Route::apiResource('favorites', FavoriteController::class)
        ->only(['index', 'update', 'destroy'])
        ->parameters(['favorites' => 'recipe'])
        ->middleware('auth:sanctum');
});
