<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Ramadan\Http\Controllers\ShowRamadanCardController;

Route::prefix('v1')->group(function (): void {
    Route::get('ramadan', ShowRamadanCardController::class)->name('ramadan.show');
});
