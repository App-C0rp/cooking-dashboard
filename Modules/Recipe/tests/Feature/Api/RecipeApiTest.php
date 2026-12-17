<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Cuisine;
use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Enums\Tag;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\RecipeIngredient;

it('lists only published recipes, newest first', function (): void {
    $older = Recipe::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $newer = Recipe::factory()->published()->create(['published_at' => now()->subDay()]);
    Recipe::factory()->create();
    Recipe::factory()->published()->create()->delete();

    $this->getJson('api/v1/recipes')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$newer->id, $older->id])
        ->assertJsonPath('meta.total', 2);
});

it('sorts recipes oldest first or by cook time when asked', function (array $sort, array $expectedOrder): void {
    $recipes = collect([
        Recipe::factory()->published()->create(['published_at' => now()->subDays(3), 'cook_minutes' => 30]),
        Recipe::factory()->published()->create(['published_at' => now()->subDays(2), 'cook_minutes' => 10]),
    ]);

    $this->getJson('api/v1/recipes?'.http_build_query(['sort' => $sort]))
        ->assertOk()
        ->assertJsonPath('data.*.id', array_map(fn (int $index): int => $recipes[$index]->id, $expectedOrder));
})->with([
    'oldest first' => [['published_at' => ['type' => 'asc']], [0, 1]],
    'quickest first' => [['cook_minutes' => ['type' => 'asc']], [1, 0]],
]);

it('lists recipe cards without steps', function (): void {
    Recipe::factory()->published()->free()->create();

    $this->getJson('api/v1/recipes')
        ->assertOk()
        ->assertJsonMissingPath('data.0.steps')
        ->assertJsonStructure(['data' => [[
            'id', 'title', 'description', 'cook_minutes', 'servings', 'difficulty' => ['value', 'label'], 'cost',
            'tags', 'is_free', 'is_locked', 'has_video', 'published_at',
            'translations', 'image', 'cuisine',
        ]], 'meta']);
});

it('filters recipes by category', function (): void {
    $category = Category::factory()->create();
    $matching = Recipe::factory()->published()->hasAttached($category)->create();
    Recipe::factory()->published()->create();

    $this->getJson("api/v1/recipes?category_id={$category->id}")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('filters recipes by cuisine', function (): void {
    $cuisine = Cuisine::factory()->create();
    $matching = Recipe::factory()->published()->for($cuisine)->create();
    Recipe::factory()->published()->for(Cuisine::factory())->create();

    $this->getJson("api/v1/recipes?cuisine_id={$cuisine->id}")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('filters recipes by mood tag', function (): void {
    $matching = Recipe::factory()->published()->create(['tags' => [Tag::Sweet, Tag::Healthy]]);
    Recipe::factory()->published()->create(['tags' => [Tag::Spicy]]);

    $this->getJson('api/v1/recipes?tag='.Tag::Sweet->value)
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('filters quick recipes', function (): void {
    $quick = Recipe::factory()->published()->create(['cook_minutes' => Recipe::QUICK_COOK_MINUTES]);
    Recipe::factory()->published()->create(['cook_minutes' => Recipe::QUICK_COOK_MINUTES + 1]);

    $this->getJson('api/v1/recipes?quick=1')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$quick->id]);
});

it('filters recipes that have a video, uploaded or linked', function (): void {
    Storage::fake('public');
    $withVideo = Recipe::factory()->published()->create(['video_path' => 'videos/koshari.mp4']);
    $withUpload = Recipe::factory()->published()->create();
    $withUpload->addMedia(UploadedFile::fake()->createWithContent('koshari.mp4', 'video'))->toMediaCollection(Recipe::VIDEO_COLLECTION);
    Recipe::factory()->published()->create(['video_path' => null]);

    $ids = $this->getJson('api/v1/recipes?has_video=true')->assertOk()->json('data.*.id');

    expect($ids)->toEqualCanonicalizing([$withVideo->id, $withUpload->id]);
});

it('ignores a false boolean filter', function (string $filter): void {
    Recipe::factory()->published()->count(2)->create(['video_path' => null, 'cook_minutes' => 60]);

    $this->getJson("api/v1/recipes?{$filter}=0")
        ->assertOk()
        ->assertJsonCount(2, 'data');
})->with(['quick', 'has_video']);

it('returns an empty list for a filter value that matches nothing', function (string $query): void {
    Recipe::factory()->published()->create();

    $this->getJson("api/v1/recipes?{$query}")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0);
})->with(['category_id=999', 'cuisine_id=abc', 'tag=unknown']);

it('paginates recipes and caps the page size', function (): void {
    Recipe::factory()->published()->count(3)->create();

    $this->getJson('api/v1/recipes?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('api/v1/recipes?per_page=1000')->assertOk()->assertJsonPath('meta.per_page', 150);
});

it('lists recipes in the same number of queries however many there are', function (): void {
    Recipe::factory()->published()->for(Cuisine::factory())->create();
    $queriesForOneRecipe = countQueries(fn () => $this->getJson('api/v1/recipes')->assertOk());

    Recipe::factory()->published()->for(Cuisine::factory())->count(4)->create();

    expect(countQueries(fn () => $this->getJson('api/v1/recipes')->assertJsonCount(5, 'data')))->toBe($queriesForOneRecipe);
});

it('shows a free recipe with its steps, video and ingredients', function (): void {
    $ingredient = Ingredient::factory()->create(['name' => ['ar' => 'طماطم', 'en' => 'Tomato']]);
    $recipe = Recipe::factory()->published()->free()->for(Cuisine::factory())->hasAttached(Category::factory())->create([
        'title' => ['ar' => 'شكشوكة', 'en' => 'Shakshuka'],
        'video_path' => 'videos/koshari.mp4',
        'video_duration' => 95,
        'steps' => [['text' => ['ar' => 'قطّع الطماطم', 'en' => 'Chop the tomatoes'], 'tip' => null, 'timer_seconds' => 60]],
    ]);
    RecipeIngredient::factory()->for($recipe)->for($ingredient)->create([
        'text' => ['ar' => '٢ طماطم', 'en' => '2 tomatoes'],
        'quantity' => 2,
        'unit' => Unit::Piece,
    ]);

    $this->getJson("api/v1/recipes/{$recipe->id}", ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Shakshuka')
        ->assertJsonPath('data.is_locked', false)
        ->assertJsonPath('data.video', ['url' => Storage::disk('public')->url('videos/koshari.mp4'), 'duration' => 95])
        ->assertJsonPath('data.steps.0.text', 'Chop the tomatoes')
        ->assertJsonPath('data.steps.0.tip', null)
        ->assertJsonPath('data.steps.0.timer_seconds', 60)
        ->assertJsonPath('data.steps.0.translations.text.ar', 'قطّع الطماطم')
        ->assertJsonPath('data.ingredients.0.text', '2 tomatoes')
        ->assertJsonPath('data.ingredients.0.unit.value', Unit::Piece->value)
        ->assertJsonPath('data.ingredients.0.ingredient.name', 'Tomato')
        ->assertJsonCount(1, 'data.categories')
        ->assertJsonStructure(['data' => ['cuisine' => ['id', 'name']]]);
});

it('locks the steps and video of a paid recipe', function (): void {
    $recipe = Recipe::factory()->published()->create(['video_path' => 'videos/koshari.mp4', 'video_duration' => 95]);

    $this->getJson("api/v1/recipes/{$recipe->id}")
        ->assertOk()
        ->assertJsonPath('data.is_free', false)
        ->assertJsonPath('data.is_locked', true)
        ->assertJsonPath('data.has_video', true)
        ->assertJsonPath('data.video', null)
        ->assertJsonPath('data.steps', null);
});

it('shows the recipe in Arabic when the app asks for an unsupported language', function (): void {
    $recipe = Recipe::factory()->published()->create(['title' => ['ar' => 'كشري', 'en' => 'Koshari']]);

    $this->getJson("api/v1/recipes/{$recipe->id}", ['Accept-Language' => 'fr'])
        ->assertOk()
        ->assertJsonPath('data.title', 'كشري')
        ->assertJsonPath('data.translations.title.en', 'Koshari');
});

it('returns not found for a draft, deleted or missing recipe', function (int $recipeId): void {
    $this->getJson("api/v1/recipes/{$recipeId}")
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
})->with([
    'draft' => fn (): int => Recipe::factory()->create()->id,
    'deleted' => fn (): int => tap(Recipe::factory()->published()->create())->delete()->id,
    'missing' => 999,
]);
