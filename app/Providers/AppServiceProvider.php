<?php

namespace App\Providers;

use App\Models\Admin;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDates();
        $this->configureModels();
        $this->configureTranslations();
    }

    /**
     * Dates are immutable, so `$date->addDay()` never changes the value a model or a caller still holds.
     * They are stored and returned in UTC (`config('app.timezone')`) and returned unformatted (ISO-8601):
     * the client formats them and converts them to the user's time zone.
     */
    protected function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
    }

    protected function configureModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'admin' => Admin::class,
        ]);
    }

    /**
     * A text with no translation in the requested language or the fallback (Arabic) is `null`, not `''`, so the
     * API returns `null` for a missing optional text.
     */
    protected function configureTranslations(): void
    {
        Translatable::allowNullForTranslation();
    }
}
