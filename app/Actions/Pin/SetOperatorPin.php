<?php

namespace App\Actions\Pin;

use App\Models\Operator;

/**
 * Stores an operator's PIN; the model's `hashed` cast hashes it.
 */
final class SetOperatorPin
{
    /**
     * Save the new PIN, replacing any previous one.
     */
    public function handle(Operator $operator, string $pin): void
    {
        $operator->forceFill(['pin' => $pin])->save();
    }
}
