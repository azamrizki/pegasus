<?php

namespace Modules\WebConfig\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider as BaseModuleServiceProvider;

/**
 * Registers the WebConfig module: the runtime settings page (maintenance, IP access lists, locale, timezone).
 */
class WebConfigServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'WebConfig';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'webconfig';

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
