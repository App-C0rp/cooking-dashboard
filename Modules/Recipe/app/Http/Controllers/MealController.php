<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\Recipe\Http\Resources\MealResource;
use Modules\Recipe\Models\Meal;

#[Group('Recipe filters', weight: 20)]
class MealController extends Controller
{
    /**
     * Every meal in the admin's order. Its `slug` is the value of the recipe list's `meal` filter. Not paginated:
     * there are only a few.
     */
    public function index(): ApiResponse
    {
        return ApiResponse::make(MealResource::collection(Meal::query()->ordered()->with('image')->get()));
    }
}
