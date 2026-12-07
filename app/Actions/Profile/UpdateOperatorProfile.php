<?php

namespace App\Actions\Profile;

use App\Models\Operator;

/**
 * Saves the details an operator edits on their own profile.
 */
final class UpdateOperatorProfile
{
    /**
     * Store the full name, email and phone; the model audits the change.
     *
     * @param  array{fullname: string, email: string|null, phone: string|null}  $data
     */
    public function handle(Operator $operator, array $data): void
    {
        $operator->fill($data)->save();
    }
}
