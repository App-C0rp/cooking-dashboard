<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One recipe in a carousel, at its place in the order.
 */
#[Fillable(['recipe_id', 'sort_order'])]
#[WithoutTimestamps]
class CarouselRecipe extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Carousel, $this>
     */
    public function carousel(): BelongsTo
    {
        return $this->belongsTo(Carousel::class);
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
