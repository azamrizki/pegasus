<?php

namespace App\Actions\Preference;

use App\Models\Operator;
use App\Models\OperatorPreference;

/**
 * Writes one row of `operator_preferences`.
 */
final class SavePreference
{
    /**
     * Create or overwrite one preference of the operator.
     */
    public function handle(Operator $operator, string $key, string $value): OperatorPreference
    {
        return $operator->operatorPreferences()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
