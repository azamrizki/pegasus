<?php

namespace App\Http\Requests\Settings;

use App\Services\DisplayTimezoneService;
use App\Services\ProfileService;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Any subset of the operator's preferences: `locale` (one of `app.supported_locales`), `theme` and
 * `timezone` (a timezone identifier, or empty to follow the default display timezone again).
 */
class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Every signed-in operator may change their own preferences.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. At least one known key must be sent (an empty
     * `timezone` counts: it resets the display timezone).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(ConfigRepository $configRepository): array
    {
        $supported = $configRepository->get('app.supported_locales', []);

        return [
            'locale' => [Rule::requiredIf(fn (): bool => ! $this->hasAny(['theme', 'timezone'])), 'string', Rule::in(is_array($supported) ? $supported : [])],
            'theme' => [Rule::requiredIf(fn (): bool => ! $this->hasAny(['locale', 'timezone'])), 'string', Rule::in(ProfileService::THEMES)],
            'timezone' => ['nullable', 'string', 'timezone:all'],
        ];
    }

    /**
     * The validated preferences as `key => value`, only the keys that were sent; an empty `timezone` is null
     * (remove the preference).
     *
     * @return array<string, string|null>
     */
    public function preferences(): array
    {
        $preferences = [];

        foreach (ProfileService::PREFERENCE_KEYS as $key) {
            if ($this->filled($key)) {
                $preferences[$key] = $this->string($key)->toString();
            } elseif ($key === DisplayTimezoneService::PREFERENCE_KEY && $this->has($key)) {
                $preferences[$key] = null;
            }
        }

        return $preferences;
    }
}
