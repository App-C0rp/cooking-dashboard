<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Resources\Meals\Pages\CreateMeal;
use Modules\Recipe\Filament\Resources\Meals\Pages\EditMeal;
use Modules\Recipe\Filament\Resources\Meals\Pages\ListMeals;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists meals in their order', function (): void {
    $second = Meal::factory()->create(['sort_order' => 2]);
    $first = Meal::factory()->create(['sort_order' => 1]);

    Livewire::test(ListMeals::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$first, $second], inOrder: true);
});

it('creates a meal with an image', function (): void {
    Livewire::test(CreateMeal::class)
        ->fillForm([
            'name' => 'سحور',
            'slug' => 'suhoor',
            'image' => UploadedFile::fake()->image('suhoor.webp'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $meal = Meal::query()->sole();

    expect($meal->getTranslation('name', 'ar'))->toBe('سحور')
        ->and($meal->image)->not->toBeNull();
});

it('requires the Arabic name, a slug and an image', function (): void {
    Livewire::test(CreateMeal::class)
        ->call('create')
        ->assertHasFormErrors(['name', 'slug', 'image']);
});

it('refuses a second meal with the same Arabic name', function (): void {
    Meal::factory()->create(['name' => ['ar' => 'سحور', 'en' => 'Suhoor']]);

    Livewire::test(CreateMeal::class)
        ->fillForm([
            'name' => 'سحور',
            'image' => UploadedFile::fake()->image('suhoor.webp'),
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

it('keeps its own name when saved again', function (): void {
    $meal = Meal::factory()->create(['name' => ['ar' => 'سحور', 'en' => 'Suhoor']]);

    Livewire::test(EditMeal::class, ['record' => $meal->getRouteKey()])
        ->fillForm(['image' => UploadedFile::fake()->image('suhoor.webp')])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('saves the order the admin drags', function (): void {
    $first = Meal::factory()->create(['sort_order' => 1]);
    $second = Meal::factory()->create(['sort_order' => 2]);

    Livewire::test(ListMeals::class)
        ->call('reorderTable', [(string) $second->id, (string) $first->id]);

    expect(Meal::query()->ordered()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

it('deletes a used meal, removing it from its recipes, and says how many', function (): void {
    $meal = Meal::factory()->create();
    $recipes = Recipe::factory()->count(2)->hasAttached($meal)->create();
    Recipe::factory()->hasAttached($meal)->create()->delete();

    Livewire::test(EditMeal::class, ['record' => $meal->getRouteKey()])
        ->assertActionExists(
            DeleteAndDetachFromRecipesAction::class,
            fn (DeleteAction $action): bool => str_contains((string) $action->getModalDescription(), '3'),
        )
        ->callAction(DeleteAndDetachFromRecipesAction::class);

    expect($meal->fresh())->toBeNull()
        ->and($recipes->first()->meals()->count())->toBe(0);
});
