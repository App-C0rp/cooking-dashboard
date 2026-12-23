<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Recipe\Database\Factories\RecipeIngredientFactory;
use Modules\Recipe\Enums\Unit;
use Spatie\Translatable\HasTranslations;

/**
 * One line of a recipe's ingredients checklist. `quantity` is for one person: the app multiplies it by the number of
 * people.
 */
#[Fillable(['text', 'quantity', 'unit', 'sort_order'])]
#[UseFactory(RecipeIngredientFactory::class)]
#[WithoutTimestamps]
class RecipeIngredient extends Model
{
    /** @use HasFactory<RecipeIngredientFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['text'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit' => Unit::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
