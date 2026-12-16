<?php

declare(strict_types=1);

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\Catalog\Http\Resources\CategoryResource;
use Modules\Catalog\Models\Category;

class CategoryController extends Controller
{
    public function index(): ApiResponse
    {
        return ApiResponse::make(CategoryResource::collection(Category::query()->with('image')->ordered()->get()));
    }

    public function show(Category $category): ApiResponse
    {
        return ApiResponse::make(CategoryResource::make($category->load('image')));
    }
}
