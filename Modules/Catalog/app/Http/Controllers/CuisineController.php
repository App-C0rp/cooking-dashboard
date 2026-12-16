<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Catalog\Http\Resources\CuisineResource;
use Modules\Catalog\Models\Cuisine;

class CuisineController extends Controller
{
    public function index(): ApiResponse
    {
        return ApiResponse::make(CuisineResource::collection(Cuisine::query()->with('image')->ordered()->get()));
    }
}
