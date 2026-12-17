<?php

declare(strict_types=1);

namespace Modules\Explore\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Explore\Http\Resources\ReelResource;
use Modules\Explore\Models\Reel;

class ReelController extends Controller
{
    /**
     * Active reels of published recipes, in the dashboard's order.
     */
    public function index(): ApiResponse
    {
        return ApiResponse::make(ReelResource::collection(
            Reel::query()->active()->withPublishedRecipe()->with('video')->ordered()->paginate(),
        ));
    }
}
