<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Illuminate\Http\Request;
use Modules\Recipe\Http\Resources\RecipeResource;
use Modules\Recipe\Models\Recipe;

class RecipeController extends Controller
{
    /**
     * Published recipe cards, newest first. Filters: see `RecipeFilter`.
     */
    public function index(Request $request): ApiResponse
    {
        $recipes = Recipe::query()
            ->published()
            ->forCard()
            ->filter($request->except(['sort', 'page', 'per_page']))
            ->sort($request->input('sort'))
            ->paginateFilter($request->integer('per_page'));

        return ApiResponse::make(RecipeResource::collection($recipes));
    }

    public function show(Recipe $recipe): ApiResponse
    {
        abort_unless($recipe->isPublished(), 404);

        return ApiResponse::make(RecipeResource::make(
            $recipe->load(['image', 'video', 'dishType.image', 'meals.image', 'tags', 'ingredients']),
        ));
    }
}
