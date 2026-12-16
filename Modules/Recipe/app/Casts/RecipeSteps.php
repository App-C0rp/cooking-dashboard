<?php

declare(strict_types=1);

namespace Modules\Recipe\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * A recipe's steps: a list of `{text: {ar, en}, tip: {ar, en}|null, timer_seconds: int|null}` in cooking order.
 *
 * Saving keeps only the languages that have text, turns a tip with no text into `null`, and drops the keys the
 * dashboard's repeater uses, so the column always holds a plain list.
 *
 * @implements CastsAttributes<array<int, array{text: array<string, string>, tip: array<string, string>|null, timer_seconds: int|null}>, array<array-key, array<string, mixed>>>
 */
class RecipeSteps implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array<int, array{text: array<string, string>, tip: array<string, string>|null, timer_seconds: int|null}>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return is_string($value) ? json_decode($value, true) : [];
    }

    /**
     * @param  array<array-key, array<string, mixed>>|null  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $steps = array_map(fn (array $step): array => [
            'text' => $this->filledTranslations(Arr::get($step, 'text')),
            'tip' => $this->filledTranslations(Arr::get($step, 'tip')) ?: null,
            'timer_seconds' => filled(Arr::get($step, 'timer_seconds')) ? (int) Arr::get($step, 'timer_seconds') : null,
        ], array_values($value ?? []));

        return json_encode($steps, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<string, string>
     */
    private function filledTranslations(mixed $translations): array
    {
        return array_filter(is_array($translations) ? $translations : [], fn (mixed $text): bool => filled($text));
    }
}
