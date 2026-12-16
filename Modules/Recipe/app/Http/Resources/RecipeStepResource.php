<?php

declare(strict_types=1);

namespace Modules\Recipe\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * One cooking step from a recipe's `steps` column: its text and tip in the request's language, the timer, and
 * every language under `translations`.
 *
 * @property-read array{text: array<string, string>, tip: array<string, string>|null, timer_seconds: int|null} $resource
 */
class RecipeStepResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'text' => localized(Arr::get($this->resource, 'text')),
            'tip' => localized(Arr::get($this->resource, 'tip')),
            'timer_seconds' => Arr::get($this->resource, 'timer_seconds'),
            'translations' => [
                'text' => Arr::get($this->resource, 'text'),
                'tip' => Arr::get($this->resource, 'tip'),
            ],
        ];
    }
}
