<?php

namespace App\Casts;

use App\Enums\Currency;
use Brick\Math\RoundingMode;
use Brick\Money\Money as BrickMoney;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Stores money as an integer of minor units (piastres) and reads it back as `Brick\Money\Money`. Never floats.
 * The currency comes from the row's `currency_code` column when it has one, EGP otherwise.
 */
class Money implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?BrickMoney
    {
        return is_null($value)
            ? null
            : BrickMoney::ofMinor($value, Arr::get($attributes, 'currency_code', Currency::EgyptianPound->value), roundingMode: RoundingMode::Down);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value instanceof BrickMoney) {
            return $value->getMinorAmount()->toInt();
        }

        return is_null($value)
            ? null
            : BrickMoney::of($value, Arr::get($attributes, 'currency_code', Currency::EgyptianPound->value), roundingMode: RoundingMode::Down)->getMinorAmount()->toInt();
    }
}
