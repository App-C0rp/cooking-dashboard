<?php

use App\Casts\Money;
use Brick\Money\Money as BrickMoney;
use Illuminate\Database\Eloquent\Model;

it('stores pounds as piastres and reads them back as money', function () {
    $cast = new Money;
    $model = new class extends Model {};

    $stored = $cast->set($model, 'price', '1.50', []);

    expect($stored)->toBe(150)
        ->and($cast->get($model, 'price', $stored, [])->isEqualTo(BrickMoney::of('1.50', 'EGP')))->toBeTrue();
});

it('keeps null as null', function () {
    $model = new class extends Model {};

    expect((new Money)->get($model, 'price', null, []))->toBeNull()
        ->and((new Money)->set($model, 'price', null, []))->toBeNull();
});
