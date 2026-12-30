<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\RecipeIngredient;
use Modules\Recipe\Models\Tag;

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
            'id', 'title', 'description', 'cook_minutes', 'difficulty' => ['value', 'label'], 'cost_per_person',
            'is_featured', 'is_free', 'is_locked', 'has_video', 'published_at',
            'image', 'dish_type' => ['id', 'name', 'image'],
            'meals' => [['id', 'name', 'image']], 'tags',
        ]], 'meta'])
        ->assertJsonMissingPath('data.0.servings')
        ->assertJsonMissingPath('data.0.cost')
        ->assertJsonMissingPath('data.0.cuisine')
        ->assertJsonMissingPath('data.0.categories');
});

it('returns the slugs of a recipe card\'s meals and tags', function (): void {
    $recipe = Recipe::factory()->published()->create();
    $recipe->meals()->sync([Meal::factory()->create(['slug' => 'iftar'])->id]);
    $recipe->attachTag(Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']));

    $this->getJson('api/v1/recipes')
        ->assertOk()
        ->assertJsonPath('data.0.meals.0.slug', 'iftar')
        ->assertJsonPath('data.0.tags.0.slug', 'lina');
});

it('filters recipes by meal slug', function (): void {
    $suhoor = Meal::factory()->create(['slug' => 'suhoor']);
    $matching = Recipe::factory()->published()->hasAttached($suhoor)->create();
    Recipe::factory()->published()->create();

    $this->getJson('api/v1/recipes?meal=suhoor')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('filters recipes by the upcoming Ramadan meal, as the chef picks do', function (string $cairoTime, string $upcomingMeal): void {
    $recipes = collect(['iftar', 'suhoor'])->mapWithKeys(fn (string $slug): array => [
        $slug => Recipe::factory()->published()->hasAttached(Meal::factory()->create(['slug' => $slug]))->create(),
    ]);
    $this->travelTo(CarbonImmutable::parse("2027-02-10 {$cairoTime}", 'Africa/Cairo'));

    $this->getJson('api/v1/recipes?upcoming_meal=1')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$recipes[$upcomingMeal]->id]);
})->with([
    'afternoon, before iftar' => ['15:00', 'iftar'],
    'evening, after iftar' => ['21:00', 'suhoor'],
]);

it('never changes the list with the time of day unless the upcoming meal is asked for', function (string $cairoTime): void {
    Recipe::factory()->published()->hasAttached(Meal::factory()->create(['slug' => 'iftar']))->create();
    Recipe::factory()->published()->hasAttached(Meal::factory()->create(['slug' => 'suhoor']))->create();
    $this->travelTo(CarbonImmutable::parse("2027-02-10 {$cairoTime}", 'Africa/Cairo'));

    $this->getJson('api/v1/recipes')->assertOk()->assertJsonCount(2, 'data');
})->with(['15:00', '21:00']);

it('returns no recipes for the upcoming meal when no meal has its slug', function (): void {
    Recipe::factory()->published()->create();
    $this->travelTo(CarbonImmutable::parse('2027-02-10 15:00', 'Africa/Cairo'));

    $this->getJson('api/v1/recipes?upcoming_meal=1')->assertOk()->assertJsonPath('data', []);
});

it('filters recipes by dish type', function (): void {
    $soup = DishType::factory()->create();
    $matching = Recipe::factory()->published()->for($soup)->create();
    Recipe::factory()->published()->create();

    $this->getJson("api/v1/recipes?dish_type={$soup->id}")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('filters recipes by tag slug, as the chef picks do', function (): void {
    $lina = Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']);
    $matching = Recipe::factory()->published()->create();
    $matching->attachTag($lina);
    Recipe::factory()->published()->create()->attachTag(Tag::create(['name' => ['ar' => 'مميز'], 'slug' => 'special']));
    $lina->update(['name' => ['ar' => 'اختيارات الشيف']]);

    $this->getJson('api/v1/recipes?tags=lina')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id])
        ->assertJsonPath('data.0.tags.0.name', 'اختيارات الشيف');
});

it('lists each recipe once when it has any of the tags asked for', function (string $query): void {
    $lina = Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']);
    $quick = Tag::create(['name' => ['ar' => 'وجبات سريعة'], 'slug' => 'quick-meals']);
    $both = Recipe::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $both->attachTags([$lina, $quick]);
    $onlyQuick = Recipe::factory()->published()->create(['published_at' => now()->subDay()]);
    $onlyQuick->attachTag($quick);
    Recipe::factory()->published()->create();

    $this->getJson("api/v1/recipes?{$query}")
        ->assertOk()
        ->assertJsonPath('data.*.id', [$onlyQuick->id, $both->id]);
})->with([
    'comma separated' => 'tags=lina,quick-meals',
    'array' => 'tags[]=lina&tags[]=quick-meals',
    'blank and repeated slugs' => 'tags=lina,,%20,quick-meals,lina',
]);

it('no longer filters by tag id', function (): void {
    $tagged = Recipe::factory()->published()->create();
    $tagged->attachTag(Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']));
    Recipe::factory()->published()->create();

    $this->getJson('api/v1/recipes?tag='.$tagged->tags->sole()->id)->assertOk()->assertJsonCount(2, 'data');
});

it('ignores a tags filter with no slugs', function (): void {
    Recipe::factory()->published()->count(2)->create();

    $this->getJson('api/v1/recipes?tags=,%20,')->assertOk()->assertJsonCount(2, 'data');
});

it('combines the tags filter with the meal filter', function (): void {
    $lina = Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']);
    $iftar = Meal::factory()->create(['slug' => 'iftar']);
    $matching = Recipe::factory()->published()->hasAttached($iftar)->create();
    $matching->attachTag($lina);
    Recipe::factory()->published()->create()->attachTag($lina);
    Recipe::factory()->published()->hasAttached($iftar)->create();

    $this->getJson('api/v1/recipes?tags=lina&meal=iftar')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('searches the Arabic and English titles and the ingredients, ignoring letter case', function (string $term): void {
    $koshari = Recipe::factory()->published()->create(['title' => ['ar' => 'كشري مصري', 'en' => 'Egyptian Koshari']]);
    RecipeIngredient::factory()->for($koshari)->create(['text' => ['ar' => 'عدس أصفر', 'en' => 'Yellow Lentils']]);
    Recipe::factory()->published()->create(['title' => ['ar' => 'ملوخية', 'en' => 'Molokhia']]);
    Recipe::factory()->create(['title' => ['ar' => 'كشري الإسكندرية', 'en' => 'Alexandria Koshari']]);

    $this->getJson('api/v1/recipes?search='.urlencode($term))
        ->assertOk()
        ->assertJsonPath('data.*.id', [$koshari->id]);
})->with([
    'Arabic title' => 'كشري',
    'English title, other case' => 'koshari',
    'Arabic ingredient' => 'عدس',
    'English ingredient, other case' => 'LENTIL',
    'surrounding spaces' => '  كشري  ',
]);

it('combines search with the other filters', function (): void {
    $iftar = Meal::factory()->create(['slug' => 'iftar']);
    $matching = Recipe::factory()->published()->hasAttached($iftar)->create(['title' => ['ar' => 'شوربة عدس']]);
    Recipe::factory()->published()->create(['title' => ['ar' => 'عدس أباظة']]);

    $this->getJson('api/v1/recipes?search=عدس&meal=iftar')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$matching->id]);
});

it('ignores a search shorter than two characters', function (string $term): void {
    Recipe::factory()->published()->count(2)->create();

    $this->getJson('api/v1/recipes?search='.urlencode($term))->assertOk()->assertJsonCount(2, 'data');
})->with(['one character' => 'ك', 'spaces' => '   ', 'one character in spaces' => ' a ']);

it('takes % and _ in a search literally', function (string $term): void {
    Recipe::factory()->published()->create(['title' => ['ar' => 'كشري', 'en' => 'Koshari']]);

    $this->getJson('api/v1/recipes?search='.urlencode($term))->assertOk()->assertJsonPath('data', []);
})->with(['%%', '__', 'k%i']);

it('lists reels two at a time, newest first, leaving out drafts and recipes without a video', function (): void {
    $reels = collect(range(1, 5))->map(fn (int $daysAgo): Recipe => Recipe::factory()->published()->create([
        'is_featured' => true,
        'video_path' => "videos/reel-{$daysAgo}.mp4",
        'published_at' => now()->subDays($daysAgo),
    ]));
    Recipe::factory()->create(['is_featured' => true, 'video_path' => 'videos/draft.mp4']);
    Recipe::factory()->published()->create(['is_featured' => true, 'video_path' => null]);
    Recipe::factory()->published()->create(['video_path' => 'videos/not-featured.mp4']);

    foreach ([1 => [0, 1], 2 => [2, 3], 3 => [4]] as $page => $indexes) {
        $this->getJson("api/v1/recipes?featured=1&has_video=1&per_page=2&page={$page}")
            ->assertOk()
            ->assertJsonPath('data.*.id', collect($indexes)->map(fn (int $index): int => $reels[$index]->id)->all())
            ->assertJsonPath('meta.total', 5);
    }
});

it('shows the length of a locked reel but not where to play it', function (): void {
    Recipe::factory()->published()->create(['is_featured' => true, 'video_path' => 'videos/koshari.mp4', 'video_duration' => 300]);

    $this->getJson('api/v1/recipes?featured=1&has_video=1')
        ->assertOk()
        ->assertJsonPath('data.0.is_locked', true)
        ->assertJsonPath('data.0.video', ['url' => null, 'duration' => 300]);
});

it('filters featured recipes', function (): void {
    $featured = Recipe::factory()->published()->create(['is_featured' => true, 'video_path' => 'videos/soup.mp4']);
    Recipe::factory()->published()->create();

    $this->getJson('api/v1/recipes?featured=true')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$featured->id])
        ->assertJsonPath('data.0.is_featured', true);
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
})->with(['quick', 'has_video', 'featured']);

it('returns an empty list for a filter value that matches nothing', function (string $query): void {
    Recipe::factory()->published()->create();

    $this->getJson("api/v1/recipes?{$query}")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0);
})->with(['meal=unknown', 'meal=999', 'dish_type=abc', 'tags=unknown', 'search=unknown']);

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
    Recipe::factory()->published()->create()->attachTag('مميز');
    $queriesForOneRecipe = countQueries(fn () => $this->getJson('api/v1/recipes')->assertOk());

    Recipe::factory()->published()->count(4)->create()->each(fn (Recipe $recipe) => $recipe->attachTag('شيف لينا'));

    expect(countQueries(fn () => $this->getJson('api/v1/recipes')->assertJsonCount(5, 'data')))->toBe($queriesForOneRecipe);
});

it('shows a free recipe with its steps, video, per-person ingredients, dish type, meals and tags', function (): void {
    $recipe = Recipe::factory()->published()->free()->hasAttached(Meal::factory()->count(2))->create([
        'title' => ['ar' => 'شكشوكة', 'en' => 'Shakshuka'],
        'video_path' => 'videos/koshari.mp4',
        'video_duration' => 95,
        'cost_per_person' => 22.5,
        'steps' => [['text' => ['ar' => 'قطّع الطماطم', 'en' => 'Chop the tomatoes'], 'timer_seconds' => 60]],
    ]);
    $recipe->attachTag('شيف لينا');
    RecipeIngredient::factory()->for($recipe)->create([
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
        ->assertJsonMissingPath('data.steps.0.tip')
        ->assertJsonPath('data.steps.0.timer_seconds', 60)
        ->assertJsonPath('data.ingredients.0.text', '2 tomatoes')
        ->assertJsonPath('data.ingredients.0.unit.value', Unit::Piece->value)
        ->assertJsonPath('data.ingredients.0.quantity', '2.00')
        ->assertJsonMissingPath('data.ingredients.0.ingredient')
        ->assertJsonPath('data.cost_per_person', '22.50')
        ->assertJsonPath('data.dish_type.id', $recipe->dish_type_id)
        ->assertJsonCount(2, 'data.meals')
        ->assertJsonCount(1, 'data.tags')
        ->assertJsonStructure(['data' => ['dish_type' => ['id', 'name', 'image']]]);
});

it('locks the steps and video of a paid recipe, keeping the video length', function (): void {
    $recipe = Recipe::factory()->published()->create(['video_path' => 'videos/koshari.mp4', 'video_duration' => 95]);

    $this->getJson("api/v1/recipes/{$recipe->id}")
        ->assertOk()
        ->assertJsonPath('data.is_free', false)
        ->assertJsonPath('data.is_locked', true)
        ->assertJsonPath('data.has_video', true)
        ->assertJsonPath('data.video', ['url' => null, 'duration' => 95])
        ->assertJsonPath('data.steps', null);
});

it('shows the recipe in Arabic when the app asks for an unsupported language', function (): void {
    $recipe = Recipe::factory()->published()->create(['title' => ['ar' => 'كشري', 'en' => 'Koshari']]);

    $this->getJson("api/v1/recipes/{$recipe->id}", ['Accept-Language' => 'fr'])
        ->assertOk()
        ->assertJsonPath('data.title', 'كشري');
});

it('returns each text once, in the language asked for', function (string $language, string $title, string $step, string $ingredient, string $dishType, string $meal, string $tag): void {
    $recipe = Recipe::factory()->published()->free()
        ->for(DishType::factory()->create(['name' => ['ar' => 'شوربة', 'en' => 'Soup']]))
        ->hasAttached(Meal::factory()->state(['name' => ['ar' => 'فطار', 'en' => 'Iftar']]))
        ->create([
            'title' => ['ar' => 'شوربة عدس', 'en' => 'Lentil soup'],
            'steps' => [['text' => ['ar' => 'اغسل العدس', 'en' => 'Wash the lentils'], 'timer_seconds' => null]],
        ]);
    $recipe->attachTag(Tag::create(['name' => ['ar' => 'شيف لينا', 'en' => 'Chef Lina'], 'slug' => 'lina']));
    RecipeIngredient::factory()->for($recipe)->create(['text' => ['ar' => 'عدس', 'en' => 'Lentils']]);

    $response = $this->getJson("api/v1/recipes/{$recipe->id}", ['Accept-Language' => $language])
        ->assertOk()
        ->assertJsonPath('data.title', $title)
        ->assertJsonPath('data.steps.0.text', $step)
        ->assertJsonPath('data.ingredients.0.text', $ingredient)
        ->assertJsonPath('data.dish_type.name', $dishType)
        ->assertJsonPath('data.meals.0.name', $meal)
        ->assertJsonPath('data.tags.0.name', $tag);

    expect($response->getContent())->not->toContain('translations');
})->with([
    'Arabic' => ['ar', 'شوربة عدس', 'اغسل العدس', 'عدس', 'شوربة', 'فطار', 'شيف لينا'],
    'English' => ['en', 'Lentil soup', 'Wash the lentils', 'Lentils', 'Soup', 'Iftar', 'Chef Lina'],
]);

it('returns not found for a draft, deleted or missing recipe', function (int $recipeId): void {
    $this->getJson("api/v1/recipes/{$recipeId}")
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
})->with([
    'draft' => fn (): int => Recipe::factory()->create()->id,
    'deleted' => fn (): int => tap(Recipe::factory()->published()->create())->delete()->id,
    'missing' => 999,
]);

it('no longer serves the removed endpoints', function (string $uri): void {
    $this->getJson($uri)->assertNotFound();
})->with([
    'api/v1/categories',
    'api/v1/categories/1',
    'api/v1/cuisines',
    'api/v1/daily-ideas',
    'api/v1/daily-ideas/today',
    'api/v1/reels',
]);
