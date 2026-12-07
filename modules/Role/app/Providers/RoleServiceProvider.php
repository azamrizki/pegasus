<?php

namespace Modules\Role\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Role module: list, export, create, edit and delete roles under the RBAC containment rules.
 */
class RoleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Role';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'role';
}
