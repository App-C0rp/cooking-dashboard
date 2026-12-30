<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use App\Models\User;
use App\Traits\FilterableWithModule;
use App\Traits\HasImage;
use App\Traits\HasVideo;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;
use Modules\Recipe\Casts\RecipeSteps;
use Modules\Recipe\Database\Factories\RecipeFactory;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Policies\RecipePolicy;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Tags\HasTags;
use Spatie\Translatable\HasTranslations;

/**
 * A full recipe with its ingredient lines, steps and video. Only published recipes reach the app; a recipe that is
 * not free shows its steps and video to subscribers only.
 *
 * It has exactly one dish type, one or more meals, and any tags (spatie/laravel-tags). Ingredient quantities and
 * `cost_per_person` are for one person: the app multiplies them by the number of people. A recipe with a video is a
 * reel; `is_featured` shows it in the reels section on Explore and needs a video. The Home carousel is separate
 * (see `Carousel`).
 *
 * `steps` is a list of `{text: {ar, en}, timer_seconds: int|null}` in cooking order.
 */
#[Fillable([
    'dish_type_id', 'title', 'description', 'cook_minutes', 'difficulty', 'cost_per_person', 'steps',
    'video_path', 'video_duration', 'is_featured', 'is_free', 'status', 'published_at',
])]
#[UseFactory(RecipeFactory::class)]
#[UsePolicy(RecipePolicy::class)]
class Recipe extends Model implements HasMedia
{
    /** @use HasFactory<RecipeFactory> */
    use FilterableWithModule, HasFactory, HasImage, HasTags, HasTranslations, HasVideo, SoftDeletes;

    /**
     * A recipe ready in this many minutes or less counts as quick (the quick filter).
     */
    public const int QUICK_COOK_MINUTES = 20;

    /**
     * Every column a recipe card needs: all but the steps, which only the recipe page shows.
     *
     * @var array<int, string>
     */
    public const array CARD_COLUMNS = [
        'id', 'dish_type_id', 'title', 'description', 'cook_minutes', 'difficulty', 'cost_per_person',
        'video_path', 'video_duration', 'is_featured', 'is_free', 'status', 'published_at',
    ];

    /**
     * @var array<int, string>
     */
    public array $translatable = ['title', 'description'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'cook_minutes' => 'integer',
            'difficulty' => Difficulty::class,
            'cost_per_person' => 'decimal:2',
            'steps' => RecipeSteps::class,
            'video_duration' => 'integer',
            'is_featured' => 'boolean',
            'is_free' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * The first publish sets `published_at`, which orders recipes newest first. Unpublishing keeps it.
     */
    protected static function booted(): void
    {
        static::saving(function (Recipe $recipe): void {
            if ($recipe->status !== ContentStatus::Published || $recipe->published_at !== null) {
                return;
            }

            $recipe->published_at = now();
        });
    }

    /**
     * @return BelongsTo<DishType, $this>
     */
    public function dishType(): BelongsTo
    {
        return $this->belongsTo(DishType::class);
    }

    /**
     * @return BelongsToMany<Meal, $this>
     */
    public function meals(): BelongsToMany
    {
        return $this->belongsToMany(Meal::class);
    }

    /**
     * @return HasMany<RecipeIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<FavoriteRecipe, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(FavoriteRecipe::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published);
    }

    /**
     * What a recipe card needs: every column but the steps, with the image, the video, the dish type, the meals, the
     * tags, and whether it is a favourite of the viewer (never, without one).
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forCard(Builder $query, ?User $viewer): void
    {
        $query->select($query->qualifyColumns(self::CARD_COLUMNS))->with(['image', 'video', 'dishType.image', 'meals.image', 'tags'])
            ->withExists(self::isFavoriteOf($viewer));
    }

    /**
     * The user's favourites, the last added first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function favoritesOf(Builder $query, User $user): void
    {
        $query->join('favorite_recipes', 'favorite_recipes.recipe_id', '=', $query->qualifyColumn('id'))
            ->where('favorite_recipes.user_id', $user->id)
            ->orderByDesc('favorite_recipes.id');
    }

    /**
     * The `is_favorite` attribute, for `withExists()` and `loadExists()`.
     *
     * @return array<string, Closure>
     */
    public static function isFavoriteOf(?User $viewer): array
    {
        return ['favorites as is_favorite' => fn (Builder $query): Builder => $query->where('user_id', $viewer?->id)];
    }

    /**
     * Whether the user (or a guest) may not see this recipe's steps and video. See `RecipePolicy::viewContent()`.
     */
    public function isLockedFor(?User $user): bool
    {
        return Gate::forUser($user)->denies('viewContent', $this);
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published;
    }
}
