<?php

namespace Modules\Permission\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Registers the Permission module, the permission catalogue: list, export, create, rename and delete permissions.
 */
class PermissionServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Permission';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'permission';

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
