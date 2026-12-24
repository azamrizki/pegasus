<?php

namespace App\Actions\Preference;

use App\Models\Operator;

/**
 * Deletes one row of `operator_preferences`.
 */
final class DeletePreference
{
    /**
     * Remove one preference of the operator, so it falls back to its default.
     */
    public function handle(Operator $operator, string $key): void
    {
        $operator->operatorPreferences()->where('key', $key)->delete();
    }
}
