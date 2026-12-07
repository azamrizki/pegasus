<?php

namespace Modules\Operator\Providers;

use App\Providers\BaseModuleServiceProvider;
use Modules\Operator\Console\CreateOperatorCommand;

/**
 * Registers the Operator module: operator accounts and the `operator:create` command.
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
}
