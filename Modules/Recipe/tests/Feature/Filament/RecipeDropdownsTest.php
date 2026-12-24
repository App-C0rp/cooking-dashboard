<?php

declare(strict_types=1);

use App\Models\Admin;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Livewire\Livewire;
use Modules\Recipe\Filament\Resources\Carousels\Pages\CreateCarousel;
use Modules\Recipe\Filament\Resources\Recipes\Pages\CreateRecipe;
use Modules\Recipe\Filament\Resources\Recipes\Pages\ListRecipes;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\Tag;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

const DROPDOWN_RECORDS = AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT + 5;

/**
 * Checks that a dropdown opens with only the first options listed and finds the others by searching.
 *
 * @param  list<string>  $firstLabels  the labels expected when it opens, in order
 */
function assertPreloadsFirstOptions(Select $field, array $firstLabels, string $searchForLast, string $lastLabel): bool
{
    expect($field->isPreloaded())->toBeTrue()
        ->and(array_values($field->getOptions()))->toBe($firstLabels)
        ->and($field->getSearchResults($searchForLast))->toContain($lastLabel);

    return true;
}

/** @return array{list<string>, string} the first labels in sort order, and the last one */
function namedInOrder(string $model, string $prefix): array
{
    $model::factory()->count(DROPDOWN_RECORDS)
        ->sequence(fn (Sequence $sequence): array => [
            'name' => ['ar' => "{$prefix} {$sequence->index}", 'en' => "{$prefix} en {$sequence->index}"],
            'sort_order' => $sequence->index + 1,
        ])
        ->create();

    $labels = array_map(fn (int $index): string => "{$prefix} {$index}", range(0, DROPDOWN_RECORDS - 1));

    return [array_slice($labels, 0, AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT), end($labels)];
}

it('opens the dish type and meal dropdowns of a recipe with the first 15 in order, and finds the rest by searching', function (): void {
    [$firstDishTypes, $lastDishType] = namedInOrder(DishType::class, 'نوع');
    [$firstMeals, $lastMeal] = namedInOrder(Meal::class, 'وجبة');

    Livewire::test(CreateRecipe::class)
        ->assertFormFieldExists('dish_type_id', checkFieldUsing: fn (Select $field): bool => assertPreloadsFirstOptions($field, $firstDishTypes, $lastDishType, $lastDishType))
        ->assertFormFieldExists('meals', checkFieldUsing: fn (Select $field): bool => assertPreloadsFirstOptions($field, $firstMeals, $lastMeal, $lastMeal));
});

it('finds a dish type by its English name too', function (): void {
    [, $lastDishType] = namedInOrder(DishType::class, 'نوع');

    Livewire::test(CreateRecipe::class)
        ->assertFormFieldExists('dish_type_id', checkFieldUsing: fn (Select $field): bool => in_array($lastDishType, $field->getSearchResults('EN '.(DROPDOWN_RECORDS - 1)), true));
});

it('opens the recipe filters with the first 15 options and finds the rest by searching', function (): void {
    [$firstDishTypes, $lastDishType] = namedInOrder(DishType::class, 'نوع');
    [$firstMeals, $lastMeal] = namedInOrder(Meal::class, 'وجبة');
    collect(range(0, DROPDOWN_RECORDS - 1))->each(fn (int $index): Tag => Tag::create(['name' => ['ar' => "وسم {$index}", 'en' => "tag {$index}"]]));

    $table = Livewire::test(ListRecipes::class)->instance()->getTable();
    $field = fn (string $filter, string $key = 'values'): Select => $table->getFilter($filter)->getForm()->getComponent($key, withHidden: true);

    assertPreloadsFirstOptions($field('dish_type', 'value'), $firstDishTypes, $lastDishType, $lastDishType);
    assertPreloadsFirstOptions($field('meals'), $firstMeals, $lastMeal, $lastMeal);

    $tags = $field('tags');
    expect($tags->isPreloaded())->toBeTrue()
        ->and($tags->getOptions())->toHaveCount(AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT)
        ->and($tags->getSearchResults('وسم '.(DROPDOWN_RECORDS - 1)))->toContain('وسم '.(DROPDOWN_RECORDS - 1));
});

it('opens the carousel recipe picker with the first 15 video recipes and finds the rest by searching', function (): void {
    Recipe::factory()->count(DROPDOWN_RECORDS)
        ->sequence(fn (Sequence $sequence): array => [
            'title' => ['ar' => "وصفة {$sequence->index}", 'en' => "recipe {$sequence->index}"],
            'video_path' => "videos/{$sequence->index}.mp4",
        ])
        ->create();
    $last = 'وصفة '.(DROPDOWN_RECORDS - 1);

    $repeater = Livewire::test(CreateCarousel::class)->instance()->form->getComponent('items');
    $field = collect($repeater->getItems())->first()->getComponent(fn ($component): bool => $component instanceof Select);

    expect($field->isPreloaded())->toBeTrue()
        ->and($field->getOptions())->toHaveCount(AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT)
        ->and($field->getSearchResults($last))->toContain($last);
});
