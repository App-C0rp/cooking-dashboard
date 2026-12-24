<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;
use Modules\Recipe\Filament\Actions\DeleteAndDetachFromRecipesAction;
use Modules\Recipe\Filament\Resources\Tags\Pages\CreateTag;
use Modules\Recipe\Filament\Resources\Tags\Pages\EditTag;
use Modules\Recipe\Filament\Resources\Tags\Pages\ListTags;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\Tag;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists tags', function (): void {
    $tags = collect(['شيف لينا', 'مميز'])->map(fn (string $name): Tag => Tag::findOrCreate($name));

    Livewire::test(ListTags::class)
        ->assertOk()
        ->assertCanSeeTableRecords($tags);
});

it('creates a tag', function (): void {
    Livewire::test(CreateTag::class)
        ->fillForm(['name' => 'وجبات سريعة', 'slug' => 'quick-meals'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Tag::query()->sole()->getTranslation('name', 'ar'))->toBe('وجبات سريعة');
});

it('renames a tag, and its recipes show the new name', function (): void {
    $recipe = Recipe::factory()->create();
    $recipe->attachTag('شيف لينا');
    $tag = Tag::findFromString('شيف لينا');

    Livewire::test(EditTag::class, ['record' => $tag->getRouteKey()])
        ->fillForm(['name' => 'الشيف لينا'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($recipe->refresh()->tags->pluck('name')->all())->toBe(['الشيف لينا']);
});

it('refuses a second tag with the same Arabic name', function (): void {
    Tag::findOrCreate('مميز');

    Livewire::test(CreateTag::class)
        ->fillForm(['name' => 'مميز'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

it('deletes a tag, removing it from its recipes, and says how many', function (): void {
    $recipes = Recipe::factory()->count(3)->create();
    $recipes->each(fn (Recipe $recipe) => $recipe->attachTag('مميز'));
    $tag = Tag::findFromString('مميز');

    Livewire::test(EditTag::class, ['record' => $tag->getRouteKey()])
        ->assertActionExists(
            DeleteAndDetachFromRecipesAction::class,
            fn (DeleteAction $action): bool => str_contains((string) $action->getModalDescription(), '3'),
        )
        ->callAction(DeleteAndDetachFromRecipesAction::class);

    expect($tag->fresh())->toBeNull()
        ->and($recipes->first()->refresh()->tags)->toBeEmpty();
});

it('keeps a panel user out unless the role grants tags', function (): void {
    $this->actingAs(Admin::factory()->panelUser()->create(), 'admin')
        ->get('admin/tags')
        ->assertForbidden();
});
