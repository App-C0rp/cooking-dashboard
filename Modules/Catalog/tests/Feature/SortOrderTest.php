<?php

declare(strict_types=1);

use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Cuisine;

it('adds a new record to the end of the list', function (string $model): void {
    $model::factory()->create(['sort_order' => 4]);

    expect($model::factory()->create()->sort_order)->toBe(5);
})->with([Cuisine::class, Category::class]);

it('starts the list at 1', function (): void {
    expect(Cuisine::factory()->create()->sort_order)->toBe(1);
});

it('keeps an order that is given', function (): void {
    Cuisine::factory()->create(['sort_order' => 4]);

    expect(Cuisine::factory()->create(['sort_order' => 2])->sort_order)->toBe(2);
});

it('lists records by their order', function (): void {
    $second = Cuisine::factory()->create(['sort_order' => 2]);
    $first = Cuisine::factory()->create(['sort_order' => 1]);

    expect(Cuisine::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id]);
});
