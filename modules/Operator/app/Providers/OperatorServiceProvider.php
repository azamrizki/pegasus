<?php

namespace Modules\Operator\Providers;

use App\Contracts\CommandSearchProvider;
use App\Providers\BaseModuleServiceProvider;
use Modules\Operator\Console\CreateOperatorCommand;
use Modules\Operator\Services\OperatorCommandSearch;

/**
 * Registers the Operator module: operator accounts, the `operator:create` command and the operators group of
 * the command palette.
 */
class OperatorServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Operator';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'operator';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        CreateOperatorCommand::class,
    ];

    /**
     * Command palette providers.
     *
     * @var list<class-string<CommandSearchProvider>>
     */
    protected array $commandSearch = [
        OperatorCommandSearch::class,
    ];
}
