<?php

declare(strict_types=1);

use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Catalog\Models\Category;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists categories', function (): void {
    $categories = Category::factory()->count(3)->create();

    Livewire::test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords($categories);
});

it('creates a category', function (): void {
    Livewire::test(CreateCategory::class)
        ->fillForm([
            'name' => 'فطار',
            'description' => 'أكلات خفيفة',
            'image' => UploadedFile::fake()->image('breakfast.webp'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Category::query()->sole()->getTranslation('name', 'ar'))->toBe('فطار');
});

it('requires the Arabic name and an image', function (): void {
    Livewire::test(CreateCategory::class)
        ->call('create')
        ->assertHasFormErrors(['name', 'image']);
});
