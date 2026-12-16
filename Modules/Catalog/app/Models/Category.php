<?php

declare(strict_types=1);

namespace Modules\Catalog\Models;

use App\Traits\HasImage;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Database\Factories\CategoryFactory;
use Spatie\EloquentSortable\Sortable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A tile on Explore (breakfast, lunch, desserts…). A recipe can be in several.
 */
#[Fillable(['name', 'description', 'sort_order'])]
#[UseFactory(CategoryFactory::class)]
class Category extends Model implements HasMedia, Sortable
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasImage, HasSortOrder, HasTranslations;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
