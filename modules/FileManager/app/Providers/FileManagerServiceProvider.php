<?php

namespace Modules\FileManager\Providers;

use App\Providers\BaseModuleServiceProvider;

/**
 * Registers the FileManager module: the file browser of the `bucket` disk and the public
 * `/assets/{path}` proxy.
 */
class FileManagerServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'FileManager';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'filemanager';
}
