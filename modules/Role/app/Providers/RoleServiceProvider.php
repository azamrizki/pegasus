<?php

namespace Modules\Role\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Registers the Role module: list, export, create, edit and delete roles under the RBAC containment rules.
 */
class RoleServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Role';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'role';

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
