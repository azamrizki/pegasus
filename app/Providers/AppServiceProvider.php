<?php

namespace App\Providers;

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\DisplayTimezoneService;
use App\Services\MenuService;
use App\Services\RbacService;
use App\Services\SettingService;
use App\Support\QueryCache\QueryCacheMixin;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\FileViewFinder;
use Nwidart\Modules\Contracts\RepositoryInterface;

/**
 * Application-wide bindings and boot-time setup: date and password defaults, the query cache macros,
 * the superadmin gate bypass, sign-in auditing, the sidebar cache, module page lookup and the
 * runtime Web Config.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /** One instance per request, so its grant-scope memo is shared by middleware and controllers. */
        $this->app->scoped(RbacService::class);

        /** One instance per request, so the display timezone is resolved once (dates serialize through it). */
        $this->app->scoped(DisplayTimezoneService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureQueryCache();
        $this->configureAuthorization();
        $this->configureAuthAuditing();
        $this->configureMenuCache();
        $this->configureModulePages();

        $this->app->make(SettingService::class)->applyRuntime();
    }

    /**
     * Let Inertia find module pages: `Operator::Index` resolves to
     * modules/Operator/views/Index.svelte, the same way app.ts resolves it.
     */
    protected function configureModulePages(): void
    {
        $this->callAfterResolving('inertia.view-finder', function (FileViewFinder $fileViewFinder): void {
            $modules = $this->app->make(RepositoryInterface::class)->allEnabled();

            foreach ($modules as $module) {
                $fileViewFinder->addNamespace($module->getName(), $module->getPath().'/views');
            }
        });
    }

    /**
     * Drop the cached sidebar tree whenever a menu entry or group changes.
     */
    protected function configureMenuCache(): void
    {
        $forget = fn () => $this->app->make(MenuService::class)->forget();

        foreach ([Module::class, ModuleGroup::class] as $model) {
            $model::saved($forget);
            $model::deleted($forget);
            $model::restored($forget);
        }
    }

    /**
     * Register the `getCache()` / `firstCache()` builder macros.
     */
    protected function configureQueryCache(): void
    {
        QueryBuilder::mixin(new QueryCacheMixin);
        EloquentBuilder::mixin(new QueryCacheMixin);
    }

    /**
     * Superadmin passes every gate, whatever permissions its role is synced with.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (Authenticatable $user): ?bool => $user instanceof Operator && $user->hasRole('superadmin') ? true : null);
    }

    /**
     * Write `login` and `logout` audit rows. A session restored from the
     * remember cookie is not a new sign-in and is skipped.
     */
    protected function configureAuthAuditing(): void
    {
        Event::listen(function (Login $event): void {
            $guard = Auth::guard($event->guard);

            if ($guard instanceof SessionGuard && $guard->viaRemember()) {
                return;
            }

            app(ActivityLogService::class)->log('login', $event->user instanceof Model ? $event->user : null, null, null, [
                'remember' => $event->remember,
                'guard' => $event->guard,
            ], (int) $event->user->getAuthIdentifier());
        });

        Event::listen(function (Logout $event): void {
            if ($event->user === null) {
                return;
            }

            app(ActivityLogService::class)->log('logout', $event->user instanceof Model ? $event->user : null, null, null, [
                'guard' => $event->guard,
            ], (int) $event->user->getAuthIdentifier());
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
