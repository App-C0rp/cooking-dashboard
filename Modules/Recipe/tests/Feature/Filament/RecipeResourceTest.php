<?php

declare(strict_types=1);

use App\Enums\VideoSource;
use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Cuisine;
use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Tag;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Filament\Resources\Recipes\Pages\CreateRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\EditRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\ListRecipes;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

/**
 * @return array<string, mixed>
 */
function validRecipeForm(): array
{
    return [
        'title' => 'شكشوكة بالجبنة الرومي',
        'cook_minutes' => 20,
        'servings' => 2,
        'difficulty' => Difficulty::Easy,
        'cost' => 45,
        'image' => UploadedFile::fake()->image('shakshuka.webp'),
        'status' => ContentStatus::Draft,
        'ingredients' => [],
        'steps' => [],
    ];
}

it('lists recipes, including their cuisine', function (): void {
    $recipes = Recipe::factory()->count(3)->for(Cuisine::factory())->create();

    Livewire::test(ListRecipes::class)
        ->assertOk()
        ->assertCanSeeTableRecords($recipes);
});

it('creates a full recipe with its categories, ingredient lines and steps', function (): void {
    $cuisine = Cuisine::factory()->create();
    $category = Category::factory()->create();
    $eggs = Ingredient::factory()->create();

    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...validRecipeForm(),
            'cuisine_id' => $cuisine->id,
            'categories' => [$category->id],
            'tags' => [Tag::Quick->value, Tag::Homestyle->value],
            'ingredients' => [
                ['text' => 'بيض', 'quantity' => 4, 'unit' => Unit::Piece->value, 'ingredient_id' => $eggs->id],
                ['text' => 'ملح وفلفل', 'quantity' => null, 'unit' => Unit::ToTaste->value, 'ingredient_id' => null],
            ],
            'steps' => [
                ['text' => ['ar' => 'سخّن الزيت', 'en' => 'Heat the oil'], 'tip' => ['ar' => null, 'en' => null], 'timer_seconds' => 180],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $recipe = Recipe::query()->with(['categories', 'ingredients'])->sole();

    expect($recipe)
        ->getTranslation('title', 'ar')->toBe('شكشوكة بالجبنة الرومي')
        ->cuisine_id->toBe($cuisine->id)
        ->tags->all()->toBe([Tag::Quick, Tag::Homestyle])
        ->steps->toBe([['text' => ['ar' => 'سخّن الزيت', 'en' => 'Heat the oil'], 'tip' => null, 'timer_seconds' => 180]])
        ->and($recipe->categories->modelKeys())->toBe([$category->id])
        ->and($recipe->ingredients->map(fn ($line): string => $line->getTranslation('text', 'ar'))->all())->toBe(['بيض', 'ملح وفلفل'])
        ->and($recipe->ingredients->first()->ingredient_id)->toBe($eggs->id)
        ->and($recipe->getFirstMedia(Recipe::IMAGE_COLLECTION))->not->toBeNull();
});

it('requires the Arabic title, the image and the numbers', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(['title' => null, 'cook_minutes' => null, 'servings' => null, 'cost' => null, 'difficulty' => null])
        ->call('create')
        ->assertHasFormErrors(['title', 'image', 'cook_minutes', 'servings', 'cost', 'difficulty']);
});

it('requires the Arabic text of every ingredient line, even while English is being edited', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(validRecipeForm())
        ->set('activeLocale', 'en')
        ->fillForm(['ingredients' => [['text' => 'Eggs', 'quantity' => 4, 'unit' => Unit::Piece->value, 'ingredient_id' => null]]])
        ->call('create')
        ->assertHasErrors(['data.ingredients.0.text']);

    expect(Recipe::query()->count())->toBe(0);
});

it('requires the Arabic text of every step', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...validRecipeForm(),
            'steps' => [['text' => ['ar' => null, 'en' => 'Heat the oil'], 'tip' => ['ar' => null, 'en' => null], 'timer_seconds' => null]],
        ])
        ->call('create')
        ->assertHasErrors(['data.steps.0.text.ar']);

    expect(Recipe::query()->count())->toBe(0);
});

it('publishes a recipe from the edit page', function (): void {
    $recipe = Recipe::factory()->create();
    $recipe->addMedia(UploadedFile::fake()->image('old.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->fillForm(['status' => ContentStatus::Published])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($recipe->refresh())
        ->status->toBe(ContentStatus::Published)
        ->published_at->not->toBeNull();
});

it('moves a deleted recipe to the trash and restores it', function (): void {
    $recipe = Recipe::factory()->create();

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->callAction('delete');

    expect($recipe->refresh()->trashed())->toBeTrue();

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->callAction('restore');

    expect($recipe->refresh()->trashed())->toBeFalse();
});

it('uploads a video and reads its length from the file', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...validRecipeForm(),
            'video_source' => VideoSource::Upload,
            'video' => UploadedFile::fake()->createWithContent('koshari.mp4', file_get_contents(base_path('tests/Fixtures/three-seconds.mp4'))),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $recipe = Recipe::query()->sole();

    expect($recipe->video_path)->toBeNull()
        ->and($recipe->video_duration)->toBe(3)
        ->and($recipe->getFirstMedia(Recipe::VIDEO_COLLECTION))->not->toBeNull();
});

it('links a video already on the media disk, by path or URL', function (string $input): void {
    Storage::disk('public')->put('videos/koshari.mp4', 'video');

    Livewire::test(CreateRecipe::class)
        ->fillForm([...validRecipeForm(), 'video_source' => VideoSource::Link, 'video_path' => $input, 'video_duration' => 95])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Recipe::query()->sole())
        ->video_path->toBe('videos/koshari.mp4')
        ->video_duration->toBe(95);
})->with([
    'path' => 'videos/koshari.mp4',
    'URL' => fn (): string => Storage::disk('public')->url('videos/koshari.mp4'),
]);

it('refuses a linked video that is missing or not a video', function (string $path): void {
    Storage::disk('public')->put('videos/notes.txt', 'text');

    Livewire::test(CreateRecipe::class)
        ->fillForm([...validRecipeForm(), 'video_source' => VideoSource::Link, 'video_path' => $path])
        ->call('create')
        ->assertHasFormErrors(['video_path']);

    expect(Recipe::query()->count())->toBe(0);
})->with(['videos/missing.mp4', 'videos/notes.txt']);

it('replaces an uploaded video with a linked one', function (): void {
    Storage::disk('public')->put('videos/koshari.mp4', 'video');
    $recipe = Recipe::factory()->create(['video_duration' => 40]);
    $recipe->addMedia(UploadedFile::fake()->image('old.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);
    $recipe->addMedia(UploadedFile::fake()->createWithContent('old.mp4', 'video'))->toMediaCollection(Recipe::VIDEO_COLLECTION);

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->assertFormSet(['video_source' => VideoSource::Upload])
        ->fillForm(['video_source' => VideoSource::Link, 'video_path' => 'videos/koshari.mp4', 'video_duration' => 95])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($recipe->refresh())
        ->video_path->toBe('videos/koshari.mp4')
        ->video_duration->toBe(95)
        ->and($recipe->getMedia(Recipe::VIDEO_COLLECTION))->toBeEmpty();
});

it('replaces a linked video with an upload, and clears the link', function (): void {
    $recipe = Recipe::factory()->create(['video_path' => 'videos/koshari.mp4', 'video_duration' => 95]);
    $recipe->addMedia(UploadedFile::fake()->image('old.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->assertFormSet(['video_source' => VideoSource::Link])
        ->fillForm([
            'video_source' => VideoSource::Upload,
            'video' => UploadedFile::fake()->createWithContent('new.mp4', file_get_contents(base_path('tests/Fixtures/three-seconds.mp4'))),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($recipe->refresh())
        ->video_path->toBeNull()
        ->video_duration->toBe(3)
        ->and($recipe->getMedia(Recipe::VIDEO_COLLECTION))->toHaveCount(1);
});
