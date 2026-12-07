<?php

namespace Modules\Module\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider as BaseModuleServiceProvider;

/**
 * Registers the Module module: the sidebar menu entries, their groups and their order.
 */
class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Module';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'module';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
