<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Modules\Recipe\Models\Carousel;
use Modules\Recipe\Models\FavoriteRecipe;
use Modules\Recipe\Models\Recipe;
use Modules\User\Support\OneTimePassword;

function addFavorites(User $user, Recipe ...$recipes): void
{
    foreach ($recipes as $recipe) {
        FavoriteRecipe::query()->create(['user_id' => $user->id, 'recipe_id' => $recipe->id]);
    }
}

dataset('users', [
    'a guest' => [fn (): User => User::factory()->guest()->create()],
    'a registered user' => [fn (): User => User::factory()->create()],
]);

it('adds a recipe once and removes it', function (User $user): void {
    Sanctum::actingAs($user);
    $recipe = Recipe::factory()->published()->create();

    $this->putJson("api/v1/favorites/{$recipe->id}")->assertOk()->assertJsonPath('data', null);
    $this->putJson("api/v1/favorites/{$recipe->id}")->assertOk();
    expect(FavoriteRecipe::query()->pluck('user_id')->all())->toBe([$user->id]);

    $this->deleteJson("api/v1/favorites/{$recipe->id}")->assertOk();
    $this->deleteJson("api/v1/favorites/{$recipe->id}")->assertOk();
    expect(FavoriteRecipe::query()->count())->toBe(0);
})->with('users');

it('lists the user\'s own favourites as cards, the last added first', function (): void {
    [$first, $second, $notMine] = Recipe::factory()->published()->count(3)->create()->all();
    $user = User::factory()->guest()->create();
    addFavorites($user, $second, $first);
    addFavorites(User::factory()->create(), $second, $notMine);
    Sanctum::actingAs($user);

    $this->getJson('api/v1/favorites')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$first->id, $second->id])
        ->assertJsonPath('data.*.is_favorite', [true, true])
        ->assertJsonPath('meta.total', 2)
        ->assertJsonMissingPath('data.0.steps');
});

it('leaves out drafts and deleted recipes, and filters by video', function (): void {
    $withVideo = Recipe::factory()->published()->create(['video_path' => 'videos/reel.mp4']);
    $withoutVideo = Recipe::factory()->published()->create();
    $deleted = Recipe::factory()->published()->create();
    $user = User::factory()->create();
    addFavorites($user, $withVideo, $withoutVideo, $deleted, Recipe::factory()->create());
    $deleted->delete();
    Sanctum::actingAs($user);

    $this->getJson('api/v1/favorites')->assertOk()->assertJsonPath('data.*.id', [$withoutVideo->id, $withVideo->id]);
    $this->getJson('api/v1/favorites?has_video=1')->assertOk()->assertJsonPath('data.*.id', [$withVideo->id]);
});

it('does not add a draft, deleted or unknown recipe', function (Closure $recipeId): void {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson('api/v1/favorites/'.$recipeId())->assertNotFound();

    expect(FavoriteRecipe::query()->count())->toBe(0);
})->with([
    'draft' => [fn (): int => Recipe::factory()->create()->id],
    'deleted' => [fn (): int => tap(Recipe::factory()->published()->create())->delete()->id],
    'unknown' => [fn (): int => 999],
]);

it('does not remove another user\'s favourite', function (): void {
    $recipe = Recipe::factory()->published()->create();
    addFavorites(User::factory()->create(), $recipe);
    Sanctum::actingAs(User::factory()->create());

    $this->deleteJson("api/v1/favorites/{$recipe->id}")->assertOk();

    expect(FavoriteRecipe::query()->count())->toBe(1);
});

it('needs a token', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertUnauthorized();
})->with([['GET', 'api/v1/favorites'], ['PUT', 'api/v1/favorites/1'], ['DELETE', 'api/v1/favorites/1']]);

it('marks favourites on every recipe endpoint for the token\'s user only', function (): void {
    $recipe = Recipe::factory()->published()->create();
    Carousel::factory()->create(['date' => today(config('app.local_timezone'))])->items()->create(['recipe_id' => $recipe->id, 'sort_order' => 1]);
    $user = User::factory()->guest()->create();
    addFavorites($user, $recipe);
    $paths = ['api/v1/recipes' => 'data.0', 'api/v1/carousel' => 'data.0', "api/v1/recipes/{$recipe->id}" => 'data'];

    foreach ($paths as $uri => $path) {
        $this->getJson($uri)->assertOk()->assertJsonPath("{$path}.is_favorite", false);
    }

    $this->withToken($user->issueToken());

    foreach ($paths as $uri => $path) {
        auth()->forgetGuards();
        $this->getJson($uri)->assertOk()->assertJsonPath("{$path}.is_favorite", true);
    }
});

it('keeps a guest\'s favourites when they register', function (): void {
    $guest = User::factory()->guest()->create();
    addFavorites($guest, $recipe = Recipe::factory()->published()->create());

    $this->withToken($guest->issueToken())->postJson('api/v1/auth/sign-in', [
        'name' => 'Mona', 'phone' => '+201012345678', 'code' => app(OneTimePassword::class)->issue('+201012345678'),
    ])->assertOk();

    expect(User::query()->firstWhere('phone', '+201012345678')->id)->toBe($guest->id)
        ->and(FavoriteRecipe::query()->where('user_id', $guest->id)->pluck('recipe_id')->all())->toBe([$recipe->id]);
});

it('adds a guest\'s favourites to the account they sign in to, without repeats', function (): void {
    [$both, $guestOnly, $accountOnly] = Recipe::factory()->published()->count(3)->create()->all();
    $account = User::factory()->create(['phone' => '+201012345678']);
    $guest = User::factory()->guest()->create();
    addFavorites($account, $both, $accountOnly);
    addFavorites($guest, $both, $guestOnly);

    $this->withToken($guest->issueToken())->postJson('api/v1/auth/sign-in', [
        'name' => 'Mona', 'phone' => '+201012345678', 'code' => app(OneTimePassword::class)->issue('+201012345678'),
    ])->assertOk();

    expect(FavoriteRecipe::query()->where('user_id', $account->id)->pluck('recipe_id')->all())
        ->toEqualCanonicalizing([$both->id, $guestOnly->id, $accountOnly->id])
        ->and(FavoriteRecipe::query()->count())->toBe(3);
});
