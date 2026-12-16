<?php

declare(strict_types=1);

namespace Modules\Catalog\Models;

use App\Traits\HasImage;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Database\Factories\CuisineFactory;
use Spatie\EloquentSortable\Sortable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A cuisine users swipe through in onboarding. A recipe can belong to one.
 */
#[Fillable(['name', 'tagline', 'description', 'sort_order'])]
#[UseFactory(CuisineFactory::class)]
class Cuisine extends Model implements HasMedia, Sortable
{
    /** @use HasFactory<CuisineFactory> */
    use HasFactory, HasImage, HasSortOrder, HasTranslations;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['name', 'tagline', 'description'];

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
