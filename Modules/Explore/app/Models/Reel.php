<?php

declare(strict_types=1);

namespace Modules\Explore\Models;

use App\Traits\HasBunnyVideo;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Explore\Database\Factories\ReelFactory;
use Modules\Explore\Models\Concerns\BelongsToRecipe;
use Spatie\EloquentSortable\Sortable;

/**
 * A short clip on Explore, separate from its recipe's full video, that opens the recipe. Bunny Stream makes its
 * cover picture. A reel of a locked recipe is locked too.
 */
#[Fillable(['recipe_id', 'video_id', 'video_duration', 'sort_order', 'is_active'])]
#[UseFactory(ReelFactory::class)]
class Reel extends Model implements Sortable
{
    /** @use HasFactory<ReelFactory> */
    use BelongsToRecipe, HasBunnyVideo, HasFactory, HasSortOrder;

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
