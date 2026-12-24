<?php

namespace App\Services;

use App\Actions\Preference\DeletePreference;
use App\Actions\Preference\OperatorPreferences;
use App\Actions\Preference\SavePreference;
use App\Models\Operator;

/**
 * Per-operator preferences such as `theme` and `locale`, stored as key/value rows.
 */
final readonly class PreferenceService
{
    public function __construct(
        private OperatorPreferences $operatorPreferences,
        private SavePreference $savePreference,
        private DeletePreference $deletePreference,
    ) {}

    /**
     * Every preference of the operator as a `key => value` map.
     *
     * @return array<string, string>
     */
    public function all(Operator $operator): array
    {
        return $this->operatorPreferences
            ->handle($operator);
    }

    /**
     * One preference, or the default when the operator never set it.
     */
    public function get(Operator $operator, string $key, ?string $default = null): ?string
    {
        return $this->all($operator)[$key] ?? $default;
    }

    /**
     * Store one preference.
     */
    public function set(Operator $operator, string $key, string $value): void
    {
        $this->savePreference
            ->handle($operator, $key, $value);
    }

    /**
     * Remove one preference, so it follows its default again.
     */
    public function forget(Operator $operator, string $key): void
    {
        $this->deletePreference
            ->handle($operator, $key);
    }
}
