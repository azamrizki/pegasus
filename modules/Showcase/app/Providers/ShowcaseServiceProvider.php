<?php

namespace Modules\Showcase\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the Showcase module: the live reference of the frontend library (form elements, form structure,
 * DataTable), each example a real component shown with its own source.
 */
class ShowcaseServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Showcase';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'showcase';
}
