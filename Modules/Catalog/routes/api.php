<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\CategoryController;
use Modules\Catalog\Http\Controllers\CuisineController;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('cuisines', CuisineController::class)->only('index');
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
});
