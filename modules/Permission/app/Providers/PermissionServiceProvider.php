<?php

namespace Modules\Permission\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Permission module, the permission catalogue: list, export, create, rename and delete permissions.
 */
class PermissionServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Permission';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'permission';
}
