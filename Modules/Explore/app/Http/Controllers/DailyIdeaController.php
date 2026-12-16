<?php

declare(strict_types=1);

namespace Modules\Explore\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Explore\Http\Resources\DailyIdeaResource;
use Modules\Explore\Models\DailyIdea;

class DailyIdeaController extends Controller
{
    /**
     * Today's idea and the past days, newest first. Future days stay hidden.
     */
    public function index(): ApiResponse
    {
        return ApiResponse::make(DailyIdeaResource::collection(
            DailyIdea::query()->upToToday()->withPublishedRecipe()->latest('date')->paginate(),
        ));
    }
}
