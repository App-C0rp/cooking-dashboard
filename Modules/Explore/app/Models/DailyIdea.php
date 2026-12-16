<?php

declare(strict_types=1);

namespace Modules\Explore\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Explore\Database\Factories\DailyIdeaFactory;
use Modules\Explore\Models\Concerns\BelongsToRecipe;
use Spatie\Translatable\HasTranslations;

/**
 * The recipe picked for one day (فكرة النهارده), with an optional "why today" line. Past days fill
 * أفكار الأيام اللي فاتت. "Today" is the date in `config('app.local_timezone')`, not in UTC.
 */
#[Fillable(['date', 'recipe_id', 'reason'])]
#[UseFactory(DailyIdeaFactory::class)]
class DailyIdea extends Model
{
    /** @use HasFactory<DailyIdeaFactory> */
    use BelongsToRecipe, HasFactory, HasTranslations;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['reason'];

    /**
     * Stored as a plain `Y-m-d` day (no time part), so comparing and unique checks match on every database.
     *
     * @return Attribute<CarbonImmutable, CarbonInterface|string>
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (string $date): CarbonImmutable => CarbonImmutable::parse($date)->startOfDay(),
            set: fn (CarbonInterface|string $date): string => CarbonImmutable::parse($date)->toDateString(),
        );
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.local_timezone'))->startOfDay();
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forToday(Builder $query): void
    {
        $query->where('date', self::today()->toDateString());
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function upToToday(Builder $query): void
    {
        $query->where('date', '<=', self::today()->toDateString());
    }
}
