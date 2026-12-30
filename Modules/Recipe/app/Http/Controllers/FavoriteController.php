<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Modules\Recipe\Http\Resources\RecipeResource;
use Modules\Recipe\Models\FavoriteRecipe;
use Modules\Recipe\Models\Recipe;

/**
 * The favourite recipes of the user the token belongs to, a guest or a registered user.
 */
#[Group('Favourites', weight: 40)]
class FavoriteController extends Controller
{
    /**
     * The user's favourites as recipe cards, the last added first. Takes the filters of `GET /recipes`. A recipe that
     * is no longer published is left out.
     */
    #[QueryParameter('has_video', 'Only recipes with a video.', type: 'bool')]
    #[QueryParameter('per_page', 'Recipes per page, at most 150.', type: 'int', default: 15)]
    public function index(Request $request): ApiResponse
    {
        $recipes = Recipe::query()
            ->published()
            ->favoritesOf($request->user())
            ->forCard($request->user())
            ->filter($request->except(['page', 'per_page']))
            ->paginateFilter($request->integer('per_page'));

        return ApiResponse::make(RecipeResource::collection($recipes));
    }

    /**
     * Adds a recipe to the favourites. Adding it again changes nothing.
     */
    public function update(Request $request, Recipe $recipe): ApiResponse
    {
        abort_unless($recipe->isPublished(), 404);

        FavoriteRecipe::query()->firstOrCreate(['user_id' => $request->user()->id, 'recipe_id' => $recipe->id]);

        return ApiResponse::message(__('recipe::messages.favorite_added'));
    }

    /**
     * Removes a recipe from the favourites. Removing one that isn't there changes nothing.
     */
    public function destroy(Request $request, Recipe $recipe): ApiResponse
    {
        $recipe->favorites()->where('user_id', $request->user()->id)->delete();

        return ApiResponse::message(__('recipe::messages.favorite_removed'));
    }
}
