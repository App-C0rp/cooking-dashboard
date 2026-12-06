<?php

namespace Modules\Core\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Every enum leaves the API as `{value, label}`: never a bare `->value` or a separate `*_label` key.
 * The enum must have a `label()` method that reads its translation.
 */
class EnumResource extends JsonResource
{
    /**
     * @return array{value: string|int, label: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
        ];
    }
}
