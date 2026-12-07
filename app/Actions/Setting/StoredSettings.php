<?php

namespace App\Actions\Setting;

use App\Models\Setting;

/**
 * Reads every stored web configuration row.
 */
final class StoredSettings
{
    /**
     * Every stored setting as a `key => value` map, values decoded from JSON.
     *
     * @return array<array-key, mixed>
     */
    public function handle(): array
    {
        return Setting::query()->pluck('value', 'key')->all();
    }
}
