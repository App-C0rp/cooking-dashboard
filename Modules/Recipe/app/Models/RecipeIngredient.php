<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Catalog\Models\Ingredient;
use Modules\Recipe\Database\Factories\RecipeIngredientFactory;
use Modules\Recipe\Enums\Unit;
use Spatie\Translatable\HasTranslations;

/**
 * One line of a recipe's ingredients checklist. `ingredient_id` links it to the master ingredient for Pick for me;
 * it is empty for lines that should not count, like salt and oil. `quantity` is for the recipe's base servings.
 */
#[Fillable(['ingredient_id', 'text', 'quantity', 'unit', 'sort_order'])]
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

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
