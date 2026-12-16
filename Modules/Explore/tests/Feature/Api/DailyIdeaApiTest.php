<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00', 'UTC'));
});

it("shows today's idea with its recipe card", function (): void {
    $idea = DailyIdea::factory()->today()->create(['reason' => ['ar' => 'الجو برد', 'en' => "It's cold"]]);

    $this->getJson('api/v1/daily-ideas/today', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.id', $idea->id)
        ->assertJsonPath('data.date', '2026-12-16')
        ->assertJsonPath('data.reason', "It's cold")
        ->assertJsonPath('data.translations.reason.ar', 'الجو برد')
        ->assertJsonPath('data.recipe.id', $idea->recipe_id)
        ->assertJsonMissingPath('data.recipe.steps');
});

it('decides today in the local time zone, not in UTC', function (): void {
    config(['app.local_timezone' => 'Africa/Cairo']);
    $this->travelTo(CarbonImmutable::parse('2026-12-16 23:30', 'UTC'));
    $idea = DailyIdea::factory()->create(['date' => '2026-12-17']);
    DailyIdea::factory()->create(['date' => '2026-12-16']);

    $this->getJson('api/v1/daily-ideas/today')
        ->assertOk()
        ->assertJsonPath('data.id', $idea->id);
});

it('returns null when no idea is picked for today', function (): void {
    DailyIdea::factory()->create(['date' => '2026-12-15']);

    $this->getJson('api/v1/daily-ideas/today')
        ->assertOk()
        ->assertExactJson(['data' => null]);
});

it("hides today's idea when its recipe is not published", function (string $recipeState): void {
    $recipe = Recipe::factory()->published()->create();
    DailyIdea::factory()->today()->for($recipe)->create();

    match ($recipeState) {
        'draft' => $recipe->update(['status' => 'draft']),
        'deleted' => $recipe->delete(),
    };

    $this->getJson('api/v1/daily-ideas/today')
        ->assertOk()
        ->assertJsonPath('data', null);
})->with(['draft', 'deleted']);

it('lists today and the past days, newest first, without future days', function (): void {
    $today = DailyIdea::factory()->today()->create();
    $yesterday = DailyIdea::factory()->create(['date' => '2026-12-15']);
    $lastWeek = DailyIdea::factory()->create(['date' => '2026-12-09']);
    DailyIdea::factory()->create(['date' => '2026-12-17']);
    DailyIdea::factory()->for(Recipe::factory())->create(['date' => '2026-12-14']);

    $this->getJson('api/v1/daily-ideas')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$today->id, $yesterday->id, $lastWeek->id])
        ->assertJsonPath('meta.total', 3);
});

it('lists past ideas in the same number of queries however many there are', function (): void {
    DailyIdea::factory()->create(['date' => '2026-12-15']);
    $queriesForOneIdea = countQueries(fn () => $this->getJson('api/v1/daily-ideas')->assertOk());

    DailyIdea::factory()->count(4)->sequence(fn ($sequence): array => ['date' => '2026-12-0'.($sequence->index + 1)])->create();

    expect(countQueries(fn () => $this->getJson('api/v1/daily-ideas')->assertJsonCount(5, 'data')))->toBe($queriesForOneIdea);
});
