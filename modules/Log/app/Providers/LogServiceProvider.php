<?php

namespace Modules\Log\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider as BaseModuleServiceProvider;

/**
 * Registers the Log module: the operator log (audit trail table and export) and the read-only log file viewer.
 */
class LogServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Log';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'log';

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
