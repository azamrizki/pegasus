<?php

namespace App\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Routing\Registrar;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Override;

/**
 * The parent of every module's service provider. On top of nwidart's boot (commands, schedules,
 * translations, Blade views when the module has any) it loads the module's `routes/web.php` in the `web` middleware group, so a
 * module needs no RouteServiceProvider or EventServiceProvider of its own, the same way the
 * Laravel 11+ application skeleton dropped them.
 */
abstract class BaseModuleServiceProvider extends ModuleServiceProvider
{
    /**
     * Boot the module and load its web routes unless the routes are cached.
     */
    #[Override]
    public function boot(): void
    {
        parent::boot();

        if ($this->app->routesAreCached()) {
            return;
        }

        $routes = module_path($this->name, 'routes/web.php');

        if (is_file($routes)) {
            $this->app->make(Registrar::class)->group(['middleware' => 'web'], $routes);
        }
    }

    /**
     * Register the module's Blade views only when it has a Blade folder. Module pages are Svelte
     * files under `views/`; a registered folder that does not exist makes `view:cache` (and so
     * `php artisan optimize`) fail.
     */
    #[Override]
    protected function registerViews(): void
    {
        $viewsPath = $this->app->make(ConfigRepository::class)->get('modules.paths.generator.views.path');
        $bladePath = is_string($viewsPath) ? module_path($this->name, $viewsPath) : null;
        $hasBladeViews = $bladePath !== null && is_dir($bladePath);

        if ($hasBladeViews) {
            parent::registerViews();
        }
    }
}
