<?php

namespace App\Actions\Setting;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Writes web configuration rows, one per key.
 */
final class SaveSettings
{
    /**
     * Create or overwrite one row per key, all in one transaction.
     *
     * @param  array<string, mixed>  $values
     */
    public function handle(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }
}
