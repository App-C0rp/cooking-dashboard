<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use App\Traits\HasImage;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Recipe\Database\Factories\DishTypeFactory;
use Spatie\EloquentSortable\Sortable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

/**
 * What kind of dish a recipe is (شوربة، سلطة، طبق رئيسي…): a tile on Explore. A recipe has exactly one, and a dish type in use can't be deleted.
 */
#[Fillable(['name', 'sort_order'])]
#[UseFactory(DishTypeFactory::class)]
class DishType extends Model implements HasMedia, Sortable
{
    /** @use HasFactory<DishTypeFactory> */
    use HasFactory, HasImage, HasSortOrder, HasTranslations;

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
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Recipe, $this>
     */
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}
