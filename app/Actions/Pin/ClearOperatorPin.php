<?php

namespace App\Actions\Pin;

use App\Models\Operator;

/**
 * Removes an operator's PIN.
 */
final class ClearOperatorPin
{
    /**
     * Forget the PIN.
     */
    public function handle(Operator $operator): void
    {
        $operator->forceFill(['pin' => null])->save();
    }
}
