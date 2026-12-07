<?php

namespace Modules\Notification\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Notification module: delivery monitoring, compose and delete, and the bell menu API.
 */
class NotificationServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Notification';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'notification';
}
