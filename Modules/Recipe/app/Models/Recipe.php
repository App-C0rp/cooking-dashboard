<?php

declare(strict_types=1);

namespace Modules\Recipe\Models;

use App\Models\User;
use App\Traits\FilterableWithModule;
use App\Traits\HasImage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Cuisine;
use Modules\Recipe\Casts\RecipeSteps;
use Modules\Recipe\Database\Factories\RecipeFactory;
use Modules\Recipe\Enums\ContentStatus;
use Modules\Recipe\Enums\Difficulty;
use Modules\Recipe\Enums\Tag;
use Modules\Recipe\Policies\RecipePolicy;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A full recipe with its ingredient lines, steps and video. Only published recipes reach the app; a recipe that is
 * not free shows its steps and video to subscribers only.
 *
 * `steps` is a list of `{text: {ar, en}, tip: {ar, en}|null, timer_seconds: int|null}` in cooking order.
 */
#[Fillable([
    'cuisine_id', 'title', 'description', 'cook_minutes', 'servings', 'difficulty', 'cost', 'tags', 'steps',
    'video_id', 'video_duration', 'is_free', 'status', 'published_at',
])]
#[UseFactory(RecipeFactory::class)]
#[UsePolicy(RecipePolicy::class)]
class Recipe extends Model implements HasMedia
{
    /** @use HasFactory<RecipeFactory> */
    use FilterableWithModule, HasFactory, HasImage, HasTranslations, SoftDeletes;

    /**
     * A recipe ready in this many minutes or less counts as quick (the مستعجل filter).
     */
    public const int QUICK_COOK_MINUTES = 20;

    /**
     * Every column a recipe card needs: all but the steps, which only the recipe page shows.
     *
     * @var array<int, string>
     */
    public const array CARD_COLUMNS = [
        'id', 'cuisine_id', 'title', 'description', 'cook_minutes', 'servings', 'difficulty', 'cost', 'tags',
        'video_id', 'video_duration', 'is_free', 'status', 'published_at',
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
            'servings' => 'integer',
            'difficulty' => Difficulty::class,
            'cost' => 'decimal:2',
            'tags' => AsEnumCollection::of(Tag::class),
            'steps' => RecipeSteps::class,
            'video_duration' => 'integer',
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
     * @return BelongsTo<Cuisine, $this>
     */
    public function cuisine(): BelongsTo
    {
        return $this->belongsTo(Cuisine::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return HasMany<RecipeIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('sort_order');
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
     * What a recipe card needs: every column but the steps, with the image and the cuisine.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forCard(Builder $query): void
    {
        $query->select(self::CARD_COLUMNS)->with(['image', 'cuisine.image']);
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

    public function hasVideo(): bool
    {
        return filled($this->video_id);
    }
}
