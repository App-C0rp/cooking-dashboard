<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\CreateDishType;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\EditDishType;
use Modules\Recipe\Filament\Resources\DishTypes\Pages\ListDishTypes;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('creates a dish type with an image', function (): void {
    Livewire::test(CreateDishType::class)
        ->fillForm([
            'name' => 'شوربة',
            'image' => UploadedFile::fake()->image('soup.webp'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DishType::query()->sole()->getTranslation('name', 'ar'))->toBe('شوربة');
});

it('refuses a second dish type with the same Arabic name', function (): void {
    DishType::factory()->create(['name' => ['ar' => 'شوربة', 'en' => 'Soup']]);

    Livewire::test(CreateDishType::class)
        ->fillForm([
            'name' => 'شوربة',
            'image' => UploadedFile::fake()->image('soup.webp'),
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

it('saves the order the admin drags', function (): void {
    $first = DishType::factory()->create(['sort_order' => 1]);
    $second = DishType::factory()->create(['sort_order' => 2]);

    Livewire::test(ListDishTypes::class)
        ->call('reorderTable', [(string) $second->id, (string) $first->id]);

    expect(DishType::query()->ordered()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

it('refuses to delete a dish type that a recipe has, with a clear message', function (bool $trashed): void {
    $dishType = DishType::factory()->create();
    $recipe = Recipe::factory()->for($dishType)->create();

    if ($trashed) {
        $recipe->delete();
    }

    Livewire::test(EditDishType::class, ['record' => $dishType->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified(__('dashboard.delete_blocked.title'));

    expect($dishType->fresh())->not->toBeNull();
})->with(['live recipe' => false, 'trashed recipe' => true]);

it('deletes a dish type no recipe has', function (): void {
    $dishType = DishType::factory()->create();

    Livewire::test(EditDishType::class, ['record' => $dishType->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($dishType->fresh())->toBeNull();
});

it('deletes only the unused dish types in a bulk delete', function (): void {
    $used = DishType::factory()->create();
    Recipe::factory()->for($used)->create();
    $unused = DishType::factory()->create();

    Livewire::test(ListDishTypes::class)
        ->selectTableRecords([$used, $unused])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertNotified();

    expect($used->fresh())->not->toBeNull()
        ->and($unused->fresh())->toBeNull();
});
