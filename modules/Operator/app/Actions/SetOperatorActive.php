<?php

namespace Modules\Operator\Actions;

use App\Models\Operator;

/**
 * Switches an operator on or off.
 */
final class SetOperatorActive
{
    /**
     * Save the active flag.
     */
    public function handle(Operator $operator, bool $active): void
    {
        $operator->update(['active' => $active]);
    }
}
