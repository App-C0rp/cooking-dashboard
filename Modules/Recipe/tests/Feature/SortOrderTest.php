<?php

declare(strict_types=1);

use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;

it('adds a new record to the end of the list', function (string $model): void {
    $model::factory()->create(['sort_order' => 4]);

    expect($model::factory()->create()->sort_order)->toBe(5);
})->with([Meal::class, DishType::class]);

it('starts the list at 1', function (): void {
    expect(Meal::factory()->create()->sort_order)->toBe(1);
});

it('keeps an order that is given', function (): void {
    Meal::factory()->create(['sort_order' => 4]);

    expect(Meal::factory()->create(['sort_order' => 2])->sort_order)->toBe(2);
});

it('lists records by their order', function (): void {
    $second = Meal::factory()->create(['sort_order' => 2]);
    $first = Meal::factory()->create(['sort_order' => 1]);

    expect(Meal::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id]);
});
