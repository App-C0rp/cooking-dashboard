<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Tag;
use Modules\Recipe\Models\Recipe;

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

it('stores steps as a plain list with empty tips as null', function (): void {
    $recipe = Recipe::factory()->create([
        'steps' => [
            'uuid-a' => ['text' => ['ar' => 'سخّن الزيت', 'en' => ''], 'tip' => ['ar' => '', 'en' => null], 'timer_seconds' => '180'],
            'uuid-b' => ['text' => ['ar' => 'ضيف الطماطم', 'en' => 'Add the tomatoes'], 'tip' => ['ar' => 'وطّي النار'], 'timer_seconds' => ''],
        ],
    ]);

    expect($recipe->refresh()->steps)->toBe([
        ['text' => ['ar' => 'سخّن الزيت'], 'tip' => null, 'timer_seconds' => 180],
        ['text' => ['ar' => 'ضيف الطماطم', 'en' => 'Add the tomatoes'], 'tip' => ['ar' => 'وطّي النار'], 'timer_seconds' => null],
    ]);
});

it('labels enums in the current language', function (): void {
    app()->setLocale('ar');
    expect(Difficulty::VeryEasy->getLabel())->toBe('سهل جداً')
        ->and(Tag::Quick->getLabel())->toBe('سريع التحضير');

    app()->setLocale('en');
    expect(Tag::StreetFood->getLabel())->toBe('Street food');
});

it('lists only published recipes in the published scope', function (): void {
    $published = Recipe::factory()->published()->create();
    Recipe::factory()->create();

    expect(Recipe::query()->published()->pluck('id')->all())->toBe([$published->id]);
});
