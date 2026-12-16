<?php

declare(strict_types=1);

use App\Models\Admin;
use Livewire\Livewire;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\CreateDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\EditDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\ListDailyIdeas;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');
});

it('lists daily ideas', function (): void {
    $ideas = DailyIdea::factory()->count(3)->create();

    Livewire::test(ListDailyIdeas::class)
        ->assertOk()
        ->assertCanSeeTableRecords($ideas);
});

it('picks a published recipe for a day with an Arabic reason', function (): void {
    $recipe = Recipe::factory()->published()->create();

    Livewire::test(CreateDailyIdea::class)
        ->fillForm(['date' => '2026-12-20', 'recipe_id' => $recipe->id, 'reason' => 'الجو برد'])
        ->call('create')
        ->assertHasNoFormErrors();

    $idea = DailyIdea::query()->sole();

    expect($idea->date->toDateString())->toBe('2026-12-20')
        ->and($idea->recipe_id)->toBe($recipe->id)
        ->and($idea->getTranslations('reason'))->toEqual(['ar' => 'الجو برد']);
});

it('offers only published recipes', function (): void {
    $published = Recipe::factory()->published()->create();
    $draft = Recipe::factory()->create();

    Livewire::test(CreateDailyIdea::class)
        ->assertFormFieldExists('recipe_id', fn ($field): bool => array_key_exists($published->id, $field->getOptions())
            && ! array_key_exists($draft->id, $field->getOptions()));
});

it('allows one idea per day', function (): void {
    DailyIdea::factory()->create(['date' => '2026-12-20']);

    Livewire::test(CreateDailyIdea::class)
        ->fillForm(['date' => '2026-12-20', 'recipe_id' => Recipe::factory()->published()->create()->id])
        ->call('create')
        ->assertHasFormErrors(['date' => 'unique']);
});

it('keeps the day when editing the same idea', function (): void {
    $idea = DailyIdea::factory()->create(['date' => '2026-12-20']);

    Livewire::test(EditDailyIdea::class, ['record' => $idea->getRouteKey()])
        ->fillForm(['reason' => 'سبب جديد'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($idea->refresh()->getTranslation('reason', 'ar'))->toBe('سبب جديد');
});

it('requires the day and the recipe', function (): void {
    Livewire::test(CreateDailyIdea::class)
        ->call('create')
        ->assertHasFormErrors(['date' => 'required', 'recipe_id' => 'required']);
});
