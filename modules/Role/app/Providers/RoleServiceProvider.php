<?php

namespace Modules\Role\Providers;

use App\Contracts\CommandSearchProvider;
use App\Providers\BaseModuleServiceProvider;
use Modules\Role\Services\RoleCommandSearch;

/**
 * Registers the Role module: list, export, create, edit and delete roles under the RBAC containment rules, and
 * the roles group of the command palette.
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

    /**
     * Command palette providers.
     *
     * @var list<class-string<CommandSearchProvider>>
     */
    protected array $commandSearch = [
        RoleCommandSearch::class,
    ];
}
