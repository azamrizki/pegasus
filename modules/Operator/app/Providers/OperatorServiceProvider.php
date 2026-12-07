<?php

namespace Modules\Operator\Providers;

use Modules\Operator\Console\CreateOperatorCommand;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Registers the Operator module: operator accounts and the `operator:create` command.
 */
class OperatorServiceProvider extends ModuleServiceProvider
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
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
