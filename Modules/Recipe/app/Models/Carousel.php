<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Recipe\Database\Factories\CarouselFactory;

/**
 * The Home carousel for one day: an ordered list of recipes that have a video. One carousel per date; the app shows
 * the active one for today, and nothing when there is none.
 */
#[Fillable(['date', 'is_active'])]
#[UseFactory(CarouselFactory::class)]
class Carousel extends Model
{
    /** @use HasFactory<CarouselFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Stored as the day alone on every database, so the one-carousel-per-date check compares like with like.
     *
     * @return Attribute<Carbon, mixed>
     */
    protected function date(): Attribute
    {
        return Attribute::set(fn (mixed $value): string => Carbon::parse($value)->toDateString());
    }

    /**
     * @return HasMany<CarouselRecipe, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CarouselRecipe::class)->orderBy('sort_order');
    }

    /**
     * The carousel's recipes in the admin's order.
     *
     * @return BelongsToMany<Recipe, $this>
     */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class, 'carousel_recipes')->orderByPivot('sort_order');
    }

    /**
     * The carousel the app shows on the given day: switched on and set for that date.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function activeOn(Builder $query, CarbonInterface $day): void
    {
        $query->where('is_active', true)->where('date', $day->toDateString());
    }
}
