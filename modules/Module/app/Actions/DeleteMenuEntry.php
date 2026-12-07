<?php

namespace Modules\Module\Actions;

use App\Models\Module;
use App\Models\ModuleGroup;

/**
 * Archives or permanently deletes a menu entry or group.
 */
final class DeleteMenuEntry
{
    /**
     * Soft-delete the record, or remove it for good when `$force` is set. The model writes the
     * audit row and drops the menu cache either way.
     */
    public function handle(Module|ModuleGroup $entry, bool $force): void
    {
        if ($force) {
            $entry->forceDelete();

            return;
        }

        $entry->delete();
    }
}
