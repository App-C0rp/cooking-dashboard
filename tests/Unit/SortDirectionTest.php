<?php

use App\Enums\SortDirection;

it('resolves a sort direction from client input', function (mixed $sortData, SortDirection $expected) {
    expect(SortDirection::resolve($sortData))->toBe($expected);
})->with([
    'asc' => [['type' => 'asc'], SortDirection::Asc],
    'desc' => [['type' => 'desc'], SortDirection::Desc],
    'upper case with spaces' => [['type' => ' DESC '], SortDirection::Desc],
    'sql injection' => [['type' => 'desc; drop table recipes'], SortDirection::Asc],
    'missing type' => [[], SortDirection::Asc],
    'not an array' => ['desc', SortDirection::Asc],
]);
