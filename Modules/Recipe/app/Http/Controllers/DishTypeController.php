<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\Recipe\Http\Resources\DishTypeResource;
use Modules\Recipe\Models\DishType;

#[Group('Recipe filters', weight: 20)]
class DishTypeController extends Controller
{
    /**
     * Every dish type in the admin's order, for Explore's tiles. Not paginated: there are only a few.
     */
    public function index(): ApiResponse
    {
        return ApiResponse::make(DishTypeResource::collection(DishType::query()->ordered()->with('image')->get()));
    }
}
