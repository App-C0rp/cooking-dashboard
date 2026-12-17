<?php

declare(strict_types=1);

namespace Modules\Explore\Models;

use App\Traits\HasSortOrder;
use App\Traits\HasVideo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Explore\Database\Factories\ReelFactory;
use Modules\Explore\Models\Concerns\BelongsToRecipe;
use Spatie\EloquentSortable\Sortable;
use Spatie\MediaLibrary\HasMedia;

/**
 * A short clip on Explore, separate from its recipe's full video, that opens the recipe. A reel of a locked recipe
 * is locked too.
 */
#[Fillable(['recipe_id', 'video_path', 'video_duration', 'sort_order', 'is_active'])]
#[UseFactory(ReelFactory::class)]
class Reel extends Model implements HasMedia, Sortable
{
    /** @use HasFactory<ReelFactory> */
    use BelongsToRecipe, HasFactory, HasSortOrder, HasVideo;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'video_duration' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
