<?php

declare(strict_types=1);

use App\Models\Admin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Recipe\Filament\Resources\Meals\Pages\CreateMeal;
use Modules\Recipe\Filament\Resources\Meals\Pages\EditMeal;
use Modules\Recipe\Filament\Resources\Tags\Pages\CreateTag;
use Modules\Recipe\Filament\Resources\Tags\Pages\EditTag;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\Tag;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

describe('a tag', function (): void {
    it('is saved with the slug the admin types', function (): void {
        Livewire::test(CreateTag::class)
            ->fillForm(['name' => 'شيف لينا', 'slug' => 'lina'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Tag::query()->sole()->slug)->toBe('lina');
    });

    it('needs a slug', function (): void {
        Livewire::test(CreateTag::class)
            ->fillForm(['name' => 'شيف لينا'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'required']);
    });

    it('refuses a slug another tag has', function (): void {
        Tag::create(['name' => ['ar' => 'مميز'], 'slug' => 'lina']);

        Livewire::test(CreateTag::class)
            ->fillForm(['name' => 'شيف لينا', 'slug' => 'lina'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    });

    it('refuses a slug that is not lowercase Latin letters, digits and hyphens', function (string $slug): void {
        Livewire::test(CreateTag::class)
            ->fillForm(['name' => 'شيف لينا', 'slug' => $slug])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    })->with(['Lina', 'لينا', 'lina_1', 'lina chef', '-lina', 'lina-']);

    it('keeps its slug when renamed', function (): void {
        $tag = Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']);

        Livewire::test(EditTag::class, ['record' => $tag->getRouteKey()])
            ->fillForm(['name' => 'الشيف لينا'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($tag->refresh())
            ->getTranslation('name', 'ar')->toBe('الشيف لينا')
            ->slug->toBe('lina');
    });

    it('made without a slug gets one from its English name first', function (): void {
        $tag = Tag::create(['name' => ['ar' => 'شيف لينا', 'en' => 'Chef Lina']]);

        expect($tag->slug)->toBe('chef-lina');
    });

    it('typed into a recipe gets a slug from its Arabic name, transliterated', function (): void {
        Recipe::factory()->create()->attachTag('مميز');

        expect(Tag::query()->sole()->slug)->toBe('mmyz');
    });

    it('typed into a recipe gets a free slug when its own is taken', function (): void {
        Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'mmyz']);

        Recipe::factory()->create()->attachTag('مميز');

        expect(Tag::findFromString('مميز')->slug)->toBe('mmyz-2');
    });

    it('typed into a recipe falls back to "tag" when its name gives no slug', function (): void {
        Recipe::factory()->create()->attachTag('🍲');

        expect(Tag::query()->sole()->slug)->toBe('tag');
    });
});

describe('a meal', function (): void {
    it('is saved with the slug the admin types', function (): void {
        Livewire::test(CreateMeal::class)
            ->fillForm([
                'name' => 'فطار',
                'slug' => 'iftar',
                'image' => UploadedFile::fake()->image('iftar.webp'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Meal::query()->sole()->slug)->toBe('iftar');
    });

    it('needs a slug, unique and in the slug format', function (): void {
        Meal::factory()->create(['slug' => 'iftar']);

        Livewire::test(CreateMeal::class)
            ->fillForm(['name' => 'فطار', 'image' => UploadedFile::fake()->image('iftar.webp')])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'required'])
            ->fillForm(['slug' => 'iftar'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique'])
            ->fillForm(['slug' => 'Iftar'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    });

    it('keeps its slug when renamed', function (): void {
        $meal = Meal::factory()->create(['name' => ['ar' => 'فطار'], 'slug' => 'iftar']);

        Livewire::test(EditMeal::class, ['record' => $meal->getRouteKey()])
            ->fillForm(['name' => 'الإفطار', 'image' => UploadedFile::fake()->image('iftar.webp')])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($meal->refresh()->slug)->toBe('iftar');
    });
});
