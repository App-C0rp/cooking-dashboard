<?php

declare(strict_types=1);

namespace App\Support;

use Nwidart\Modules\Support\ModuleServiceProvider as BaseModuleServiceProvider;

/**
 * The base of every module's `{Name}ServiceProvider`. nwidart registers a module's views folder even when the module
 * has none, and `view:cache` (run by `optimize` on deploy) then fails on the missing folder. Modules here have no
 * views by default (`config/modules.php` doesn't generate them), so the folder is registered only when it exists.
 */
abstract class ModuleServiceProvider extends BaseModuleServiceProvider
{
    #[\Override]
    protected function registerViews(): void
    {
        if (! is_dir(module_path($this->name, config('modules.paths.generator.views.path')))) {
            return;
        }

        parent::registerViews();
    }
}
