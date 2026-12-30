<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Modules\Recipe\Http\Resources\RecipeResource;
use Modules\Recipe\Models\Carousel;

#[Group('Home', weight: 10)]
class ShowTodayCarouselController extends Controller
{
    /**
     * Today's active carousel, by Cairo's date, as published recipe cards in the admin's order. Empty when there is
     * none.
     */
    public function __invoke(Request $request): ApiResponse
    {
        $recipes = Carousel::query()
            ->activeOn(today(config('app.local_timezone')))
            ->first()
            ?->recipes()
            ->published()
            ->forCard($request->user('sanctum'))
            ->get();

        return ApiResponse::make(RecipeResource::collection($recipes ?? []));
    }
}
