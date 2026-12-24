<?php

namespace Modules\Operator\Http\Requests;

use App\Models\Operator;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The edit-operator form. The username cannot change.
 */
class UpdateOperatorRequest extends FormRequest
{
    /**
     * Route middleware already checks `operator.update`; the service checks the target.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. The role and the permissions are capped
     * at what the actor may hand out, so holding `operator.update` never becomes a path to
     * self-promotion.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(RbacService $rbacService): array
    {
        $actor = $this->user();
        $actor = $actor instanceof Operator ? $actor : null;
        $operator = $this->route('operator');

        return [
            'role' => ['required', 'string', Rule::in($rbacService->assignableRoles($actor)->map(fn (Role $role): string => (string) $role->name)->all())],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in($rbacService->grantablePermissionNames($actor)->all())],
            'password' => ['nullable', 'string', 'min:6'],
            ...self::attributeRules($operator instanceof Operator ? $operator->id : null),
        ];
    }

    /**
     * The rules of the operator's own attributes, shared with the restore from its history
     * (OperatorHistoryRestorer), so both accept the same values.
     *
     * @param  int|null  $operatorId  The edited operator, whose own email is not a duplicate.
     * @return array<string, array<mixed>>
     */
    public static function attributeRules(?int $operatorId): array
    {
        return [
            'fullname' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('operators', 'email')->ignore($operatorId)],
            'phone' => ['nullable', 'string', 'max:25'],
            'active' => ['nullable', 'boolean'],
            'blocked' => ['nullable', 'boolean'],
            'blocked_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The validated form for the service. Unchecked switches are not submitted, so a missing
     * `active` / `blocked` means off and missing `permissions` means none.
     *
     * @return array{role: string, permissions: list<string>, password: string|null, fullname: string|null, email: string|null, phone: string|null, active: bool, blocked: bool, blocked_reason: string|null}
     */
    public function operatorData(): array
    {
        $permissions = $this->validated('permissions');

        return [
            'role' => $this->string('role')->toString(),
            'permissions' => is_array($permissions) ? array_values(array_filter($permissions, is_string(...))) : [],
            'password' => $this->filled('password') ? $this->string('password')->toString() : null,
            'fullname' => $this->optional('fullname'),
            'email' => $this->optional('email'),
            'phone' => $this->optional('phone'),
            'active' => $this->boolean('active'),
            'blocked' => $this->boolean('blocked'),
            'blocked_reason' => $this->optional('blocked_reason'),
        ];
    }

    /**
     * A trimmed text field, null when left empty.
     */
    private function optional(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }
}
