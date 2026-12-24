<?php

namespace Modules\Role\Http\Requests;

use App\Models\Operator;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The role form, for both create and update. The permission picker only offers what the operator may grant,
 * so anything else is rejected here as well; RoleService checks it again before writing.
 */
class SaveRoleRequest extends FormRequest
{
    /**
     * The route's `can:role.create` / `can:role.update` middleware already gated the request.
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
    public function rules(RbacService $rbacService): array
    {
        $actor = $this->user();
        $grantable = $rbacService->grantablePermissionNames($actor instanceof Operator ? $actor : null)->all();

        $role = $this->route('role');

        return [
            ...self::attributeRules($role instanceof Role ? $role->id : null),
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($grantable)],
        ];
    }

    /**
     * The rules of the role's own attributes, shared with the restore from its history (RoleHistoryRestorer), so
     * both accept the same values.
     *
     * @param  int|null  $roleId  The edited role, whose own name is not a duplicate.
     * @return array<string, array<mixed>>
     */
    public static function attributeRules(?int $roleId): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Role::class, 'name')->ignore($roleId)],
            'requires_2fa' => ['nullable', 'boolean'],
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
            'name' => $this->translate('messages.role.fields.name'),
            'permissions' => $this->translate('messages.role.fields.permissions'),
            'permissions.*' => $this->translate('messages.role.fields.permissions'),
        ];
    }

    /**
     * The validated form, typed. A missing `permissions` field means none, an unchecked 2FA switch means off.
     *
     * @return array{name: string, requires_2fa: bool, permissions: list<string>}
     */
    public function roleData(): array
    {
        $permissions = $this->validated('permissions') ?? [];

        return [
            'name' => $this->string('name')->trim()->toString(),
            'requires_2fa' => $this->boolean('requires_2fa'),
            'permissions' => array_values(array_unique(array_map(strval(...), is_array($permissions) ? $permissions : []))),
        ];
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
