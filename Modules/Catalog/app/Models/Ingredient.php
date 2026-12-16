<?php

declare(strict_types=1);

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Database\Factories\IngredientFactory;
use Spatie\Translatable\HasTranslations;

/**
 * The master ingredient list. Pick for me matches what the user has against it; common ones are suggested as chips.
 */
#[Fillable(['name', 'is_common'])]
#[UseFactory(IngredientFactory::class)]
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_common' => 'boolean',
        ];
    }
}
