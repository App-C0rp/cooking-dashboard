<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Modules\Recipe\Http\Resources\RecipeResource;
use Modules\Recipe\ModelFilters\RecipeFilter;
use Modules\Recipe\Models\Recipe;

#[Group('Recipes', weight: 30)]
class RecipeController extends Controller
{
    /**
     * Published recipe cards, newest first. Filters: see `RecipeFilter`; the attributes document them for the API docs,
     * which can't read the filter class. An unknown filter value returns an empty list.
     */
    #[QueryParameter('tags', 'Tag slugs, comma separated or as `tags[]`. A recipe matches if it has any of them.', type: 'string', example: 'lina,quick-meals')]
    #[QueryParameter('meal', 'A meal slug.', type: 'string', example: 'iftar')]
    #[QueryParameter('upcoming_meal', 'Only recipes for the upcoming Ramadan meal: iftar from Fajr to Maghrib (Cairo time), suhoor otherwise.', type: 'bool')]
    #[QueryParameter('dish_type', 'A dish type id, from `GET /dish-types`.', type: 'int')]
    #[QueryParameter('search', 'Matches the title or any ingredient, in any language, ignoring letter case. Ignored when shorter than '.RecipeFilter::MIN_SEARCH_LENGTH.' characters.', type: 'string', example: 'عدس')]
    #[QueryParameter('quick', 'Only recipes that cook in '.Recipe::QUICK_COOK_MINUTES.' minutes or less.', type: 'bool')]
    #[QueryParameter('has_video', 'Only recipes with a video.', type: 'bool')]
    #[QueryParameter('featured', 'Only featured recipes. Reels are `featured=1&has_video=1&per_page=2`.', type: 'bool')]
    #[QueryParameter('sort', 'Newest first by default. `sort[published_at][type]` or `sort[cook_minutes][type]`, each `asc` or `desc`.', type: 'object', example: ['cook_minutes' => ['type' => 'asc']])]
    #[QueryParameter('per_page', 'Recipes per page, at most 150.', type: 'int', default: 15)]
    public function index(Request $request): ApiResponse
    {
        $recipes = Recipe::query()
            ->published()
            ->forCard($request->user('sanctum'))
            ->filter($request->except(['sort', 'page', 'per_page']))
            ->sort($request->input('sort'))
            ->paginateFilter($request->integer('per_page'));

        return ApiResponse::make(RecipeResource::collection($recipes));
    }

    public function show(Request $request, Recipe $recipe): ApiResponse
    {
        abort_unless($recipe->isPublished(), 404);

        return ApiResponse::make(RecipeResource::make(
            $recipe->load(['image', 'video', 'dishType.image', 'meals.image', 'tags', 'ingredients'])
                ->loadExists(Recipe::isFavoriteOf($request->user('sanctum'))),
        ));
    }
}
