<?php

namespace Modules\Monitoring\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Monitoring module: the in-app Horizon dashboard under `/monitor/horizon`.
 */
class MonitoringServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Monitoring';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'monitoring';
}
