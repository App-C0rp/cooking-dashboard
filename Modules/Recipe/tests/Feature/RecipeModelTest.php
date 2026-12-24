<?php

declare(strict_types=1);

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Unit;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Recipe;
use Modules\Recipe\Models\Tag;

it('sets the publish date the first time a recipe is published', function (): void {
    Carbon::setTestNow('2026-12-16 10:00:00');
    $recipe = Recipe::factory()->create();

    expect($recipe->published_at)->toBeNull();

    $recipe->update(['status' => ContentStatus::Published]);

    expect($recipe->published_at->toDateTimeString())->toBe('2026-12-16 10:00:00');
});

it('keeps the first publish date when a recipe is unpublished and published again', function (): void {
    Carbon::setTestNow('2026-12-16 10:00:00');
    $recipe = Recipe::factory()->published()->create();

    Carbon::setTestNow('2026-12-20 10:00:00');
    $recipe->update(['status' => ContentStatus::Draft]);
    $recipe->update(['status' => ContentStatus::Published]);

    expect($recipe->published_at->toDateTimeString())->toBe('2026-12-16 10:00:00');
});

it('stores steps as a plain list, keeping only the text and timer', function (): void {
    $recipe = Recipe::factory()->create([
        'steps' => [
            'uuid-a' => ['text' => ['ar' => 'سخّن الزيت', 'en' => ''], 'timer_seconds' => '180'],
            'uuid-b' => ['text' => ['ar' => 'ضيف الطماطم', 'en' => 'Add the tomatoes'], 'tip' => ['ar' => 'وطّي النار'], 'timer_seconds' => ''],
        ],
    ]);

    expect($recipe->refresh()->steps)->toBe([
        ['text' => ['ar' => 'سخّن الزيت'], 'timer_seconds' => 180],
        ['text' => ['ar' => 'ضيف الطماطم', 'en' => 'Add the tomatoes'], 'timer_seconds' => null],
    ]);
});

it('labels enums in the current language', function (): void {
    app()->setLocale('ar');
    expect(Difficulty::VeryEasy->getLabel())->toBe('سهل جداً')
        ->and(Unit::Piece->getLabel())->toBe('حبة');

    app()->setLocale('en');
    expect(Difficulty::VeryEasy->getLabel())->toBe('Very easy');
});

it('lists only published recipes in the published scope', function (): void {
    $published = Recipe::factory()->published()->create();
    Recipe::factory()->create();

    expect(Recipe::query()->published()->pluck('id')->all())->toBe([$published->id]);
});

it('has one dish type, meals and tags', function (): void {
    $dishType = DishType::factory()->create();
    $meals = Meal::factory()->count(2)->create();
    $recipe = Recipe::factory()->for($dishType)->hasAttached($meals)->create();
    $recipe->attachTags(['شيف لينا', 'مميز']);

    expect($recipe->refresh())
        ->dishType->is($dishType)->toBeTrue()
        ->meals->modelKeys()->toEqualCanonicalizing($meals->modelKeys())
        ->tags->pluck('name')->all()->toEqualCanonicalizing(['شيف لينا', 'مميز'])
        ->and($dishType->recipes->modelKeys())->toBe([$recipe->id])
        ->and($meals->first()->recipes->modelKeys())->toBe([$recipe->id]);
});

it('attaches a meal to a factory recipe unless one is given', function (): void {
    $meal = Meal::factory()->create();

    expect(Recipe::factory()->create()->meals)->toHaveCount(1)
        ->and(Recipe::factory()->hasAttached($meal)->create()->meals->modelKeys())->toBe([$meal->id]);
});

it('removes a deleted meal from its recipes', function (): void {
    $meal = Meal::factory()->create();
    $recipe = Recipe::factory()->hasAttached($meal)->create();

    $meal->delete();

    expect($recipe->meals()->count())->toBe(0);
});

it('stores the cost per person and featured flag', function (): void {
    $recipe = Recipe::factory()->create(['cost_per_person' => 12.5, 'is_featured' => true]);

    expect($recipe->refresh())
        ->cost_per_person->toBe('12.50')
        ->is_featured->toBeTrue();
});

it('refuses a duplicate Arabic name in the database, not only in the form', function (string $model): void {
    $model::query()->create(['name' => ['ar' => 'سحور', 'en' => 'Suhoor']]);

    $model::query()->create(['name' => ['ar' => 'سحور', 'en' => 'Pre-dawn meal']]);
})->with([Meal::class, DishType::class, Tag::class])->throws(UniqueConstraintViolationException::class);
