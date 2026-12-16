<?php

declare(strict_types=1);

namespace Modules\Explore\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Explore\Http\Resources\DailyIdeaResource;
use Modules\Explore\Models\DailyIdea;

class ShowTodayDailyIdeaController extends Controller
{
    /**
     * Today's idea, or `data: null` when none is picked (or its recipe is not published).
     */
    public function __invoke(): ApiResponse
    {
        return ApiResponse::make(
            DailyIdea::query()->forToday()->withPublishedRecipe()->first()?->toResource(DailyIdeaResource::class),
        );
    }
}
