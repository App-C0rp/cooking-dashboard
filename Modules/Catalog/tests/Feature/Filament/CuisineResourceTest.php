<?php

declare(strict_types=1);

use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\CreateCuisine;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\EditCuisine;
use Modules\Catalog\Filament\Resources\Cuisines\Pages\ListCuisines;
use Modules\Catalog\Models\Cuisine;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists cuisines', function (): void {
    $cuisines = Cuisine::factory()->count(3)->create();

    Livewire::test(ListCuisines::class)
        ->assertOk()
        ->assertCanSeeTableRecords($cuisines);
});

it('creates a cuisine with an Arabic name and an image', function (): void {
    Livewire::test(CreateCuisine::class)
        ->fillForm([
            'name' => 'المطبخ المصري',
            'tagline' => 'أصيل',
            'image' => UploadedFile::fake()->image('egyptian.webp'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cuisine = Cuisine::query()->sole();

    expect($cuisine->getTranslation('name', 'ar'))->toBe('المطبخ المصري')
        ->and($cuisine->getTranslations('name'))->not->toHaveKey('en')
        ->and($cuisine->getFirstMedia(Cuisine::IMAGE_COLLECTION))->not->toBeNull();
});

it('saves the English name next to the Arabic one', function (): void {
    Livewire::test(CreateCuisine::class)
        ->fillForm([
            'name' => 'المطبخ المصري',
            'image' => UploadedFile::fake()->image('egyptian.webp'),
        ])
        ->set('activeLocale', 'en')
        ->fillForm(['name' => 'Egyptian'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Cuisine::query()->sole()->getTranslations('name'))->toEqual(['ar' => 'المطبخ المصري', 'en' => 'Egyptian']);
});

it('requires the Arabic name', function (): void {
    Livewire::test(CreateCuisine::class)
        ->fillForm(['image' => UploadedFile::fake()->image('egyptian.webp')])
        ->call('create')
        ->assertHasFormErrors(['name']);

    expect(Cuisine::query()->count())->toBe(0);
});

it('requires the Arabic name while English is being edited', function (): void {
    Livewire::test(CreateCuisine::class)
        ->set('activeLocale', 'en')
        ->fillForm([
            'name' => 'Egyptian',
            'image' => UploadedFile::fake()->image('egyptian.webp'),
        ])
        ->call('create')
        ->assertHasFormErrors(['name']);

    expect(Cuisine::query()->count())->toBe(0);
});

it('requires an image', function (): void {
    Livewire::test(CreateCuisine::class)
        ->fillForm(['name' => 'المطبخ المصري'])
        ->call('create')
        ->assertHasFormErrors(['image' => 'required']);
});

it('updates a cuisine', function (): void {
    $cuisine = Cuisine::factory()->create(['name' => ['ar' => 'قديم', 'en' => 'Old']]);
    $cuisine->addMedia(UploadedFile::fake()->image('old.webp'))->toMediaCollection(Cuisine::IMAGE_COLLECTION);

    Livewire::test(EditCuisine::class, ['record' => $cuisine->getRouteKey()])
        ->fillForm(['name' => 'جديد'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($cuisine->refresh()->getTranslations('name'))->toEqual(['ar' => 'جديد', 'en' => 'Old']);
});

it('keeps guests out', function (): void {
    auth('admin')->logout();

    $this->get(route('filament.admin.resources.cuisines.index'))->assertRedirect('admin/login');
});
