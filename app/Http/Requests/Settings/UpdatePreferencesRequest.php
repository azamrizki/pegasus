<?php

namespace App\Http\Requests\Settings;

use App\Services\ProfileService;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Any subset of the operator's preferences: `locale` (one of `app.supported_locales`) and `theme`.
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
     * Get the validation rules that apply to the request. At least one known key must be sent.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(ConfigRepository $configRepository): array
    {
        $supported = $configRepository->get('app.supported_locales', []);

        return [
            'locale' => ['required_without_all:theme', 'string', Rule::in(is_array($supported) ? $supported : [])],
            'theme' => ['required_without_all:locale', 'string', Rule::in(ProfileService::THEMES)],
        ];
    }

    /**
     * The validated preferences as `key => value`, only the keys that were sent.
     *
     * @return array<string, string>
     */
    public function preferences(): array
    {
        $preferences = [];

        foreach (ProfileService::PREFERENCE_KEYS as $key) {
            if ($this->filled($key)) {
                $preferences[$key] = $this->string($key)->toString();
            }
        }

        return $preferences;
    }
}
