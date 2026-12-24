<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Recipe\Models\Carousel;
use Modules\Recipe\Models\Recipe;

function carouselOn(string $date, Recipe ...$recipes): Carousel
{
    $carousel = Carousel::factory()->create(['date' => $date]);

    foreach (array_values($recipes) as $position => $recipe) {
        $carousel->items()->create(['recipe_id' => $recipe->id, 'sort_order' => $position + 1]);
    }

    return $carousel;
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-10 12:00', 'Africa/Cairo'));
});

it('returns today\'s carousel as recipe cards in the admin\'s order', function (): void {
    [$first, $second, $third] = Recipe::factory()->published()->count(3)->create(['video_path' => 'videos/reel.mp4'])->all();
    carouselOn('2027-02-10', $second, $third, $first);
    carouselOn('2027-02-11', $first);

    $this->getJson('api/v1/carousel')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$second->id, $third->id, $first->id])
        ->assertJsonStructure(['data' => ['*' => ['id', 'title', 'is_locked', 'video' => ['url', 'duration'], 'image', 'dish_type', 'meals', 'tags']]])
        ->assertJsonMissingPath('data.0.steps')
        ->assertJsonMissingPath('data.0.pivot');
});

it('returns an empty list when today has no active carousel', function (bool $isActive, string $date): void {
    $carousel = carouselOn($date, Recipe::factory()->published()->create());
    $carousel->update(['is_active' => $isActive]);

    $this->getJson('api/v1/carousel')->assertOk()->assertExactJson(['data' => []]);
})->with([
    'switched off' => [false, '2027-02-10'],
    'only tomorrow\'s' => [true, '2027-02-11'],
    'only yesterday\'s' => [true, '2027-02-09'],
]);

it('returns an empty list when there is no carousel at all', function (): void {
    $this->getJson('api/v1/carousel')->assertOk()->assertExactJson(['data' => []]);
});

it('leaves out draft and deleted recipes', function (): void {
    $published = Recipe::factory()->published()->create();
    $deleted = Recipe::factory()->published()->create();
    carouselOn('2027-02-10', Recipe::factory()->create(), $published, $deleted);
    $deleted->delete();

    $this->getJson('api/v1/carousel')->assertOk()->assertJsonPath('data.*.id', [$published->id]);
});

it('goes by Cairo\'s date, not UTC\'s', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-11 00:30', 'Africa/Cairo'));
    $tomorrowInCairo = Recipe::factory()->published()->create();
    carouselOn('2027-02-10', Recipe::factory()->published()->create());
    carouselOn('2027-02-11', $tomorrowInCairo);

    $this->getJson('api/v1/carousel')->assertOk()->assertJsonPath('data.*.id', [$tomorrowInCairo->id]);
});

it('loads the carousel in the same number of queries however many recipes it has', function (): void {
    $carousel = carouselOn('2027-02-10', Recipe::factory()->published()->create());
    $queriesForOneRecipe = countQueries(fn () => $this->getJson('api/v1/carousel')->assertOk());

    Recipe::factory()->published()->count(4)->create()
        ->each(fn (Recipe $recipe, int $index) => $carousel->items()->create(['recipe_id' => $recipe->id, 'sort_order' => $index + 2]));

    expect(countQueries(fn () => $this->getJson('api/v1/carousel')->assertJsonCount(5, 'data')))->toBe($queriesForOneRecipe);
});
