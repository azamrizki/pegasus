<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Models\ModuleGroup;

/**
 * Brings an archived menu entry or group back.
 */
final class RestoreMenuEntry
{
    /**
     * Restore the record; the model writes the `restored` audit row and drops the menu cache.
     */
    public function handle(Module|ModuleGroup $entry): void
    {
        $entry->restore();
    }
}
