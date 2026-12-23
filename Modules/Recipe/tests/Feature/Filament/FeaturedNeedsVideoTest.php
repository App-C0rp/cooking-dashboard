<?php

declare(strict_types=1);

use App\Enums\VideoSource;
use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Filament\Resources\Recipes\Pages\CreateRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\EditRecipe;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

/**
 * @return array<string, mixed>
 */
function featuredRecipeForm(): array
{
    return [
        'title' => 'شوربة عدس',
        'dish_type_id' => DishType::factory()->create()->id,
        'meals' => [Meal::factory()->create()->id],
        'cook_minutes' => 30,
        'difficulty' => Difficulty::Easy,
        'cost_per_person' => 10,
        'image' => UploadedFile::fake()->image('soup.webp'),
        'status' => ContentStatus::Draft,
        'is_featured' => true,
        'ingredients' => [],
        'steps' => [],
    ];
}

it('refuses a featured recipe with no video', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm(featuredRecipeForm())
        ->call('create')
        ->assertHasFormErrors(['is_featured']);

    expect(Recipe::query()->count())->toBe(0);
});

it('features a recipe with an uploaded video', function (): void {
    Livewire::test(CreateRecipe::class)
        ->fillForm([
            ...featuredRecipeForm(),
            'video_source' => VideoSource::Upload,
            'video' => UploadedFile::fake()->createWithContent('soup.mp4', file_get_contents(base_path('tests/Fixtures/three-seconds.mp4'))),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Recipe::query()->sole()->is_featured)->toBeTrue();
});

it('features a recipe with a linked video', function (): void {
    Storage::disk('public')->put('videos/soup.mp4', 'video');

    Livewire::test(CreateRecipe::class)
        ->fillForm([...featuredRecipeForm(), 'video_source' => VideoSource::Link, 'video_path' => 'videos/soup.mp4'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Recipe::query()->sole()->is_featured)->toBeTrue();
});

it('refuses to remove the video of a featured recipe', function (): void {
    Storage::disk('public')->put('videos/soup.mp4', 'video');
    $recipe = Recipe::factory()->hasAttached(Meal::factory())->create(['is_featured' => true, 'video_path' => 'videos/soup.mp4']);
    $recipe->addMedia(UploadedFile::fake()->image('soup.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->fillForm(['video_path' => null])
        ->call('save')
        ->assertHasFormErrors(['is_featured']);

    expect($recipe->refresh()->video_path)->toBe('videos/soup.mp4');
});
