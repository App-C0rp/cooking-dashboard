<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use App\Traits\HasImage;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Recipe\Database\Factories\MealFactory;
use Modules\Recipe\Traits\HasFixedSlug;
use Spatie\EloquentSortable\Sortable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

/**
 * When a recipe is eaten (سحور، فطار، غداء…). A recipe fits one or more meals. The slug names the meal in the app and
 * the code: `iftar` and `suhoor` are the meals chef picks follow.
 */
#[Fillable(['name', 'slug', 'sort_order'])]
#[UseFactory(MealFactory::class)]
class Meal extends Model implements HasMedia, Sortable
{
    /** @use HasFactory<MealFactory> */
    use HasFactory, HasFixedSlug, HasImage, HasSortOrder, HasTranslations;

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
     * @return BelongsToMany<Recipe, $this>
     */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class);
    }
}
