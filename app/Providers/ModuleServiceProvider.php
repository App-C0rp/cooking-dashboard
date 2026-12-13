<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Boots every module under `Modules/{Name}`: its own service provider, its translations (namespace = the module
 * name in lower case, e.g. `__('recipe::messages.key')`), its migrations and its versioned API routes
 * (`routes/v1/api.php`, served under `/api/v1`).
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->modules()->each(function (string $module): void {
            $provider = "Modules\\{$module}\\Providers\\{$module}ServiceProvider";

            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        });
    }

    public function boot(): void
    {
        $this->modules()->each(fn (string $module) => $this->bootModule($module));
    }

    protected function bootModule(string $module): void
    {
        $path = base_path("Modules/{$module}");

        $this->loadTranslationsFrom("{$path}/lang", Str::lower($module));
        $this->loadMigrationsFrom("{$path}/database/migrations");

        if (File::exists("{$path}/routes/v1/api.php")) {
            Route::middleware('api')->prefix('api/v1')->group("{$path}/routes/v1/api.php");
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    protected function modules(): \Illuminate\Support\Collection
    {
        if (! File::isDirectory(base_path('Modules'))) {
            return collect();
        }

        return collect(File::directories(base_path('Modules')))->map(fn (string $directory): string => basename($directory));
    }
}
