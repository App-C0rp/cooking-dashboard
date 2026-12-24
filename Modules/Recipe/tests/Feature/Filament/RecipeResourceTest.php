<?php

declare(strict_types=1);

use App\Enums\VideoSource;
use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Filament\Resources\Recipes\Pages\CreateRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\EditRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\ListRecipes;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\Tag;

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
        'dish_type_id' => DishType::factory()->create()->id,
        'meals' => [Meal::factory()->create()->id],
        'cook_minutes' => 20,
        'difficulty' => Difficulty::Easy,
        'cost_per_person' => 22.5,
        'image' => UploadedFile::fake()->image('shakshuka.webp'),
        'status' => ContentStatus::Draft,
        'ingredients' => [],
        'steps' => [],
    ];
}

it('lists recipes with their dish type, meals and tags', function (): void {
    $recipes = Recipe::factory()->count(3)->hasAttached(Meal::factory())->create();
    $recipes->first()->attachTag('شيف لينا');

    Livewire::test(ListRecipes::class)
        ->assertOk()
        ->assertCanSeeTableRecords($recipes);
});

it('creates a full recipe with its meals, tags, per-person ingredient lines and steps', function (): void {
    $dishType = DishType::factory()->create();
    $meals = Meal::factory()->count(2)->create();
    $existingTag = Tag::findOrCreate('مميز');

    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...validRecipeForm(),
            'dish_type_id' => $dishType->id,
            'meals' => $meals->modelKeys(),
            'tags' => ['مميز', 'شيف لينا'],
            'ingredients' => [
                ['text' => 'بيض', 'quantity' => 2, 'unit' => Unit::Piece->value],
                ['text' => 'ملح وفلفل', 'quantity' => null, 'unit' => Unit::ToTaste->value],
            ],
            'steps' => [
                ['text' => ['ar' => 'سخّن الزيت', 'en' => 'Heat the oil'], 'timer_seconds' => 180],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $recipe = Recipe::query()->with(['meals', 'tags', 'ingredients'])->sole();

    expect($recipe)
        ->getTranslation('title', 'ar')->toBe('شكشوكة بالجبنة الرومي')
        ->dish_type_id->toBe($dishType->id)
        ->cost_per_person->toBe('22.50')
        ->is_featured->toBeFalse()
        ->steps->toBe([['text' => ['ar' => 'سخّن الزيت', 'en' => 'Heat the oil'], 'timer_seconds' => 180]])
        ->and($recipe->meals->modelKeys())->toEqualCanonicalizing($meals->modelKeys())
        ->and($recipe->tags->pluck('name')->all())->toEqualCanonicalizing(['مميز', 'شيف لينا'])
        ->and($recipe->tags->modelKeys())->toContain($existingTag->id)
        ->and(Tag::query()->count())->toBe(2)
        ->and($recipe->ingredients->map(fn ($line): string => $line->getTranslation('text', 'ar'))->all())->toBe(['بيض', 'ملح وفلفل'])
        ->and($recipe->ingredients->first()->quantity)->toBe('2.00')
        ->and($recipe->getFirstMedia(Recipe::IMAGE_COLLECTION))->not->toBeNull();
});

it('requires the Arabic title, the image, the dish type, a meal and the numbers', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(['title' => null, 'cook_minutes' => null, 'cost_per_person' => null, 'difficulty' => null])
        ->call('create')
        ->assertHasFormErrors(['title', 'image', 'dish_type_id', 'meals', 'cook_minutes', 'cost_per_person', 'difficulty']);
});

it('accepts a cost of 0 and refuses a negative one', function (float $cost, bool $valid): void {
    $form = Livewire::test(CreateRecipe::class)
        ->fillForm([...validRecipeForm(), 'cost_per_person' => $cost])
        ->call('create');

    $valid ? $form->assertHasNoFormErrors() : $form->assertHasFormErrors(['cost_per_person']);
})->with([
    'free to make' => [0, true],
    'negative' => [-1, false],
]);

it('refuses an ingredient quantity of 0 or less, and allows an empty one', function (?float $quantity, bool $valid): void {
    $form = Livewire::test(CreateRecipe::class)
        ->fillForm([...validRecipeForm(), 'ingredients' => [['text' => 'بيض', 'quantity' => $quantity, 'unit' => Unit::Piece->value]]])
        ->call('create');

    $valid ? $form->assertHasNoErrors() : $form->assertHasErrors(['data.ingredients.0.quantity']);
})->with([
    'empty' => [null, true],
    'positive' => [0.25, true],
    'zero' => [0, false],
    'negative' => [-2, false],
]);

it('filters the table by dish type, meal, tag, featured and video', function (): void {
    $soup = DishType::factory()->create();
    $suhoor = Meal::factory()->create();
    $matching = Recipe::factory()->for($soup)->hasAttached($suhoor)->create([
        'is_featured' => true,
        'video_path' => 'videos/soup.mp4',
    ]);
    $matching->attachTag('شيف لينا');
    $other = Recipe::factory()->create();

    Livewire::test(ListRecipes::class)
        ->filterTable('dish_type', $soup->id)
        ->filterTable('meals', [$suhoor->id])
        ->filterTable('tags', [Tag::findFromString('شيف لينا')->id])
        ->filterTable('is_featured', true)
        ->filterTable('has_video', true)
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
});

it('requires the Arabic text of every ingredient line, even while English is being edited', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(validRecipeForm())
        ->set('activeLocale', 'en')
        ->fillForm(['ingredients' => [['text' => 'Eggs', 'quantity' => 4, 'unit' => Unit::Piece->value]]])
        ->call('create')
        ->assertHasErrors(['data.ingredients.0.text']);

    expect(Recipe::query()->count())->toBe(0);
});

it('requires the Arabic text of every step', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...validRecipeForm(),
            'steps' => [['text' => ['ar' => null, 'en' => 'Heat the oil'], 'timer_seconds' => null]],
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

it('shows the video length greyed out, for either source', function (VideoSource $source): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(['video_source' => $source])
        ->assertFormFieldDisabled('video_duration');
})->with([VideoSource::Upload, VideoSource::Link]);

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
