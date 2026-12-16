<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use BackedEnum;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An enum value with its label in the request's language: `{value, label}`.
 *
 * @property-read BackedEnum&HasLabel $resource
 */
class EnumResource extends JsonResource
{
    /**
     * @return array{value: int|string, label: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->resource->value,
            'label' => $this->resource->getLabel(),
        ];
    }
}
