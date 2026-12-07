<?php

namespace App\Actions\Preference;

use App\Models\Operator;

/**
 * Reads one operator's rows in `operator_preferences`.
 */
final class OperatorPreferences
{
    /**
     * Every preference of the operator as a `key => value` map.
     *
     * @return array<string, string>
     */
    public function handle(Operator $operator): array
    {
        /** @var array<string, string> */
        return $operator->operatorPreferences()->pluck('value', 'key')->all();
    }
}
