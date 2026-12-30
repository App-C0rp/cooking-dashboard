<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;
use PlatformCommunity\Flysystem\BunnyCDN\BunnyCDNAdapter;
use PlatformCommunity\Flysystem\BunnyCDN\BunnyCDNClient;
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
        $this->configureStorage();
        $this->configureApiDocs();
    }

    /**
     * Scramble's API docs (`/docs/api`) are open locally; elsewhere only to an admin signed in to the dashboard,
     * which uses the `admin` guard, not the default one.
     */
    protected function configureApiDocs(): void
    {
        Gate::define('viewApiDocs', fn (mixed $user = null): bool => auth('admin')->check());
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
            'user' => User::class,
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

    /**
     * The `bunnycdn` disk driver, for a Bunny Storage zone served through its pull zone (`url`). Production keeps
     * media there by setting `MEDIA_DISK=bunny`; local development keeps the `public` disk.
     */
    protected function configureStorage(): void
    {
        Storage::extend('bunnycdn', function (Application $app, array $config): FilesystemAdapter {
            $adapter = new BunnyCDNAdapter(
                new BunnyCDNClient(
                    (string) Arr::get($config, 'storage_zone'),
                    (string) Arr::get($config, 'api_key'),
                    (string) Arr::get($config, 'region'),
                ),
                (string) Arr::get($config, 'url'),
            );

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
