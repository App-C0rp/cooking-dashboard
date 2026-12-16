<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Recipe\Http\Controllers\RecipeController;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('recipes', RecipeController::class)->only(['index', 'show']);
});
