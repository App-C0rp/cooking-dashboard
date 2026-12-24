<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Recipe\Http\Resources\RecipeResource;
use Modules\Recipe\Models\Carousel;

class ShowTodayCarouselController extends Controller
{
    /**
     * Today's active carousel, by Cairo's date, as published recipe cards in the admin's order. Empty when there is
     * none.
     */
    public function __invoke(): ApiResponse
    {
        $recipes = Carousel::query()
            ->activeOn(today(config('app.local_timezone')))
            ->first()
            ?->recipes()
            ->published()
            ->forCard()
            ->get();

        return ApiResponse::make(RecipeResource::collection($recipes ?? []));
    }
}
