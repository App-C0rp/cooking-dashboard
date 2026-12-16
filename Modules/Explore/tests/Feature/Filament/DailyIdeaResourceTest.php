<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\CreateDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\EditDailyIdea;
use Modules\Explore\Filament\Resources\DailyIdeas\Pages\ListDailyIdeas;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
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
        ->assertFormFieldExists('recipe_id', fn (Select $field): bool => array_key_exists($published->id, $field->getSearchResults(''))
            && ! array_key_exists($draft->id, $field->getSearchResults('')));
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

it('finds published recipes by their title in either language, ignoring case', function (string $search): void {
    $shakshuka = Recipe::factory()->published()->create(['title' => ['ar' => 'شكشوكة بالجبنة', 'en' => 'Cheesy Shakshuka']]);
    $koshari = Recipe::factory()->published()->create(['title' => ['ar' => 'كشري', 'en' => 'Koshari']]);
    $draft = Recipe::factory()->create(['title' => ['ar' => 'شكشوكة مسودة', 'en' => 'Draft Shakshuka']]);

    Livewire::test(CreateDailyIdea::class)
        ->assertFormFieldExists('recipe_id', function (Select $field) use ($search, $shakshuka, $koshari, $draft): bool {
            $results = $field->getSearchResults($search);

            return array_key_exists($shakshuka->id, $results)
                && ! array_key_exists($koshari->id, $results)
                && ! array_key_exists($draft->id, $results);
        });
})->with(['Arabic' => 'شكشوكة', 'English' => 'shakshuka', 'upper case' => 'SHAK']);
