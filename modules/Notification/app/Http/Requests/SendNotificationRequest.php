<?php

namespace Modules\Notification\Http\Requests;

use App\Models\Operator;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Notification\Services\NotificationMonitorService;

/**
 * The compose form: what to say and to whom. The link must be an internal path or an http(s) URL, so a
 * notification can never carry a `javascript:` link into every operator's bell.
 */
class SendNotificationRequest extends FormRequest
{
    /**
     * The route's `can:notification.create` middleware already gated the request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(NotificationMonitorService::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:[:-][a-z0-9]+)*$/'],
            'link' => ['nullable', 'string', 'max:255', 'regex:/^(?:\/(?![\/\\\\])|https?:\/\/)\S*$/i'],
            'target' => ['required', 'string', Rule::in(NotificationMonitorService::TARGETS)],
            'operators' => ['exclude_unless:target,operators', 'required', 'array'],
            'operators.*' => ['integer', 'distinct', Rule::exists(Operator::class, 'id')->whereNull('deleted_at')],
            'roles' => ['exclude_unless:target,roles', 'required', 'array'],
            'roles.*' => ['string', 'distinct', Rule::exists(Role::class, 'name')],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => $this->translate('messages.notifications.fields.type'),
            'title' => $this->translate('messages.notifications.fields.title'),
            'description' => $this->translate('messages.notifications.fields.description'),
            'icon' => $this->translate('messages.notifications.fields.icon'),
            'link' => $this->translate('messages.notifications.fields.link'),
            'target' => $this->translate('messages.notifications.fields.target'),
            'operators' => $this->translate('messages.notifications.fields.operators'),
            'operators.*' => $this->translate('messages.notifications.fields.operators'),
            'roles' => $this->translate('messages.notifications.fields.roles'),
            'roles.*' => $this->translate('messages.notifications.fields.roles'),
        ];
    }

    /**
     * The validated form, typed. Empty optional texts become null; the recipient list that does not belong to
     * the chosen audience is dropped.
     *
     * @return array{type: string, title: string, description: string|null, icon: string|null, link: string|null, target: string, operators: list<int>, roles: list<string>}
     */
    public function notificationData(): array
    {
        $target = $this->string('target')->toString();
        $operators = $target === 'operators' ? $this->validated('operators', []) : [];
        $roles = $target === 'roles' ? $this->validated('roles', []) : [];

        return [
            'type' => $this->string('type')->toString(),
            'title' => $this->string('title')->trim()->toString(),
            'description' => $this->optionalText('description'),
            'icon' => $this->optionalText('icon'),
            'link' => $this->optionalText('link'),
            'target' => $target,
            'operators' => array_values(array_map(intval(...), is_array($operators) ? $operators : [])),
            'roles' => array_values(array_map(strval(...), is_array($roles) ? $roles : [])),
        ];
    }

    /**
     * A trimmed text field, or null when left empty.
     */
    private function optionalText(string $key): ?string
    {
        $value = $this->string($key)->trim()->toString();

        return $value === '' ? null : $value;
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
