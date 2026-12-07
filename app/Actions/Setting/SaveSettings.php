<?php

namespace App\Actions\Setting;

use App\Models\Setting;
use Illuminate\Database\ConnectionInterface;

/**
 * Writes web configuration rows, one per key.
 */
final class SaveSettings
{
    public function __construct(
        private readonly ConnectionInterface $connectionInterface,
    ) {}

    /**
     * Create or overwrite one row per key, all in one transaction.
     *
     * @param  array<string, mixed>  $values
     */
    public function handle(array $values): void
    {
        $this->connectionInterface
            ->transaction(function () use ($values): void {
                foreach ($values as $key => $value) {
                    Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
                }
            });
    }
}
