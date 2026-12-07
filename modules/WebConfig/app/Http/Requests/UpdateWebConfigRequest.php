<?php

namespace Modules\WebConfig\Http\Requests;

use App\Services\SettingService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\WebConfig\Services\WebConfigService;

/**
 * One card of the Web Config page. Every key is optional: each card submits only its own fields.
 *
 * @phpstan-import-type Settings from WebConfigService
 */
class UpdateWebConfigRequest extends FormRequest
{
    /**
     * The route's `can:web-config.update` middleware already gated the request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. Every IP list entry must be an address or a CIDR
     * range.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(WebConfigService $webConfigService): array
    {
        $ipList = [
            'sometimes',
            'array',
            'max:500',
            function (string $attribute, mixed $value, Closure $fail) use ($webConfigService): void {
                foreach ((array) $value as $ip) {
                    if (! is_string($ip) || ! $webConfigService->isIpOrRange($ip)) {
                        $fail($this->translate('messages.webConfig.validation.invalidIp'));

                        return;
                    }
                }
            },
        ];

        return [
            'maintenance' => ['sometimes', 'boolean'],
            'maintenance_whitelist' => $ipList,
            'access_whitelist' => $ipList,
            'access_blacklist' => $ipList,
            'locale' => ['sometimes', 'string', Rule::in($webConfigService->supportedLocales())],
            'timezone' => ['sometimes', 'string', 'timezone:all'],
        ];
    }

    /**
     * Refuse a save that would lock the current operator out through the access lists.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(WebConfigService $webConfigService): array
    {
        return [
            function (Validator $validator) use ($webConfigService): void {
                foreach ($webConfigService->lockoutErrors($this->ip(), $this->all()) as $field => $message) {
                    $validator->errors()->add($field, $this->translate($message));
                }
            },
        ];
    }

    /**
     * The validated keys for the service, typed. Only the submitted keys are present.
     *
     * @return Settings
     */
    public function settings(): array
    {
        $validated = $this->validated();
        $settings = [];

        if (array_key_exists('maintenance', $validated)) {
            $settings['maintenance'] = $this->boolean('maintenance');
        }

        foreach (SettingService::IP_LISTS as $key) {
            if (array_key_exists($key, $validated)) {
                $settings[$key] = $this->ipList($validated[$key]);
            }
        }

        foreach (['locale', 'timezone'] as $key) {
            if (is_string($validated[$key] ?? null)) {
                $settings[$key] = $validated[$key];
            }
        }

        return $settings;
    }

    /**
     * Trim and de-duplicate the IP lists before validation, so the rules and the lock-out check run against
     * exactly what will be stored. An empty list arrives as an empty string (null after the middleware).
     */
    protected function prepareForValidation(): void
    {
        foreach (SettingService::IP_LISTS as $key) {
            if ($this->has($key)) {
                $this->merge([$key => collect((array) $this->input($key))
                    ->map(fn (mixed $ip): mixed => is_string($ip) ? trim($ip) : $ip)
                    ->reject(fn (mixed $ip): bool => $ip === '' || $ip === null)
                    ->unique()
                    ->values()
                    ->all()]);
            }
        }
    }

    /**
     * The entries of a validated IP list.
     *
     * @return list<string>
     */
    private function ipList(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /**
     * Translate a line, falling back to the key.
     */
    private function translate(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
