<?php

declare(strict_types=1);

use App\Models\Admin;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\CreateIngredient;
use Modules\Catalog\Filament\Resources\Ingredients\Pages\ListIngredients;
use Modules\Catalog\Models\Ingredient;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists ingredients and filters the common ones', function (): void {
    $common = Ingredient::factory()->common()->create();
    $other = Ingredient::factory()->create();

    Livewire::test(ListIngredients::class)
        ->assertCanSeeTableRecords([$common, $other])
        ->filterTable('is_common', true)
        ->assertCanSeeTableRecords([$common])
        ->assertCanNotSeeTableRecords([$other]);
});

it('creates a common ingredient', function (): void {
    Livewire::test(CreateIngredient::class)
        ->fillForm(['name' => 'بيض', 'is_common' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Ingredient::query()->sole())
        ->getTranslation('name', 'ar')->toBe('بيض')
        ->is_common->toBeTrue();
});

it('requires the Arabic name', function (): void {
    Livewire::test(CreateIngredient::class)
        ->fillForm(['is_common' => true])
        ->call('create')
        ->assertHasFormErrors(['name']);
});
