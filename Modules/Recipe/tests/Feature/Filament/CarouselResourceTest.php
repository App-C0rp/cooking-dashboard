<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Filament\Resources\Carousels\Pages\CreateCarousel;
use Modules\Recipe\Filament\Resources\Carousels\Pages\EditCarousel;
use Modules\Recipe\Filament\Resources\Carousels\Pages\ListCarousels;
use Modules\Recipe\Models\Carousel;
use Modules\Recipe\Models\CarouselRecipe;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

function recipeWithVideo(): Recipe
{
    return Recipe::factory()->create(['video_path' => 'videos/'.fake()->unique()->slug().'.mp4']);
}

it('lists carousels, newest date first', function (): void {
    $older = Carousel::factory()->create(['date' => '2027-02-10']);
    $newer = Carousel::factory()->create(['date' => '2027-02-11']);

    Livewire::test(ListCarousels::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true);
});

it('creates a carousel for a date with its video recipes in order', function (): void {
    $first = recipeWithVideo();
    $second = Recipe::factory()->create();
    $second->addMedia(UploadedFile::fake()->createWithContent('soup.mp4', 'video'))->toMediaCollection(Recipe::VIDEO_COLLECTION);

    Livewire::test(CreateCarousel::class)
        ->fillForm([
            'date' => '2027-02-10',
            'is_active' => true,
            'items' => [['recipe_id' => $second->id], ['recipe_id' => $first->id]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $carousel = Carousel::query()->with('items')->sole();

    expect($carousel)
        ->date->toDateString()->toBe('2027-02-10')
        ->is_active->toBeTrue()
        ->and($carousel->items->pluck('recipe_id')->all())->toBe([$second->id, $first->id]);
});

it('refuses a recipe without a video', function (): void {
    $withoutVideo = Recipe::factory()->create(['video_path' => null]);

    Livewire::test(CreateCarousel::class)
        ->fillForm(['date' => '2027-02-10', 'items' => [['recipe_id' => $withoutVideo->id]]])
        ->call('create')
        ->assertHasFormErrors();

    expect(Carousel::query()->count())->toBe(0);
});

it('needs a date and at least one recipe', function (): void {
    Livewire::test(CreateCarousel::class)
        ->fillForm(['date' => null, 'items' => []])
        ->call('create')
        ->assertHasFormErrors(['date' => 'required', 'items']);
});

it('refuses a second carousel for the same date', function (): void {
    Carousel::factory()->create(['date' => '2027-02-10']);

    Livewire::test(CreateCarousel::class)
        ->fillForm(['date' => '2027-02-10', 'items' => [['recipe_id' => recipeWithVideo()->id]]])
        ->call('create')
        ->assertHasFormErrors(['date' => 'unique']);
});

it('refuses the same recipe twice in one carousel', function (): void {
    $recipe = recipeWithVideo();

    Livewire::test(CreateCarousel::class)
        ->fillForm(['date' => '2027-02-10', 'items' => [['recipe_id' => $recipe->id], ['recipe_id' => $recipe->id]]])
        ->call('create')
        ->assertHasFormErrors();

    expect(Carousel::query()->count())->toBe(0);
});

it('switches a carousel off from the list', function (): void {
    $carousel = Carousel::factory()->create();

    Livewire::test(ListCarousels::class)
        ->call('updateTableColumnState', 'is_active', (string) $carousel->getKey(), false);

    expect($carousel->refresh()->is_active)->toBeFalse();
});

it('filters active and inactive carousels', function (): void {
    $active = Carousel::factory()->create();
    $inactive = Carousel::factory()->inactive()->create();

    Livewire::test(ListCarousels::class)
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$active]);
});

it('deletes a carousel with its recipe list, keeping the recipes', function (): void {
    $recipe = recipeWithVideo();
    $carousel = Carousel::factory()->create();
    $carousel->items()->create(['recipe_id' => $recipe->id, 'sort_order' => 1]);

    Livewire::test(EditCarousel::class, ['record' => $carousel->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect(Carousel::query()->count())->toBe(0)
        ->and(CarouselRecipe::query()->count())->toBe(0)
        ->and($recipe->fresh())->not->toBeNull();
});
