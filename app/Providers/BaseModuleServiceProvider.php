<?php

namespace App\Providers;

use App\Contracts\CommandSearchProvider;
use App\Contracts\HistoryRestorer;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Database\Eloquent\Model;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Override;

/**
 * The parent of every module's service provider. On top of nwidart's boot (commands, schedules,
 * translations, Blade views when the module has any) it loads the module's `routes/web.php` in the `web` middleware group, so a
 * module needs no RouteServiceProvider or EventServiceProvider of its own, the same way the
 * Laravel 11+ application skeleton dropped them. The classes in `$commandSearch` are tagged as command
 * palette providers, the models in `$history` join the record history registry (config/history.php).
 */
abstract class BaseModuleServiceProvider extends ModuleServiceProvider
{
    /**
     * The module's command palette providers (record search groups).
     *
     * @var list<class-string<CommandSearchProvider>>
     */
    protected array $commandSearch = [];

    /**
     * The module's records with a change history (`GET /log-history/{alias}/{id}`): alias => model, or alias =>
     * `['model' => Model::class, 'restorer' => XHistoryRestorer::class]` to let operators holding `<alias>.update`
     * put values back from it ({@see HistoryRestorer}). Reading a history needs the `<alias>.read` permission.
     *
     * @var array<string, class-string<Model>|array{model: class-string<Model>, restorer?: class-string<HistoryRestorer>}>
     */
    protected array $history = [];

    /**
     * Register the module, tag its command palette providers and add its records to the history registry.
     */
    #[Override]
    public function register(): void
    {
        parent::register();

        if ($this->commandSearch !== []) {
            $this->app->tag($this->commandSearch, CommandSearchProvider::TAG);
        }

        foreach ($this->history as $alias => $entry) {
            $entry = is_array($entry) ? $entry : ['model' => $entry];

            $this->app->make(ConfigRepository::class)
                ->set("history.subjects.{$alias}", [...$entry, 'permission' => "{$alias}.read"]);
        }
    }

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
