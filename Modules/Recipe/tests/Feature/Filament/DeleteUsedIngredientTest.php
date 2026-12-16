<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\EditIngredient;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\ListIngredients;
use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Models\RecipeIngredient;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('refuses to delete an ingredient that a recipe uses, with a clear message', function (): void {
    $ingredient = Ingredient::factory()->create();
    RecipeIngredient::factory()->for($ingredient)->create();

    Livewire::test(EditIngredient::class, ['record' => $ingredient->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified(__('dashboard.delete_blocked.title'));

    expect($ingredient->fresh())->not->toBeNull();
});

it('deletes an ingredient no recipe uses', function (): void {
    $ingredient = Ingredient::factory()->create();

    Livewire::test(EditIngredient::class, ['record' => $ingredient->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($ingredient->fresh())->toBeNull();
});

it('deletes only the unused ingredients in a bulk delete', function (): void {
    $used = Ingredient::factory()->create();
    RecipeIngredient::factory()->for($used)->create();
    $unused = Ingredient::factory()->create();

    Livewire::test(ListIngredients::class)
        ->selectTableRecords([$used, $unused])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertNotified();

    expect($used->fresh())->not->toBeNull()
        ->and($unused->fresh())->toBeNull();
});
