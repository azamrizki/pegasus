<?php

namespace Modules\Auth\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Auth module: sign-in, sign-out, passcode and two-factor authentication.
 */
class AuthServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Auth';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'auth';
}
