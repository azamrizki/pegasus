<?php

namespace App\Actions\Profile;

use App\Models\Operator;

/**
 * Replaces an operator's password.
 */
final class UpdateOperatorPassword
{
    /**
     * Store the new password; the `hashed` cast hashes it.
     */
    public function handle(Operator $operator, string $password): void
    {
        $operator->forceFill(['password' => $password])->save();
    }
}
