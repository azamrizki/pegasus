<?php

namespace Modules\Operator\Http\Requests;

use App\Models\Operator;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The create-operator form.
 */
class StoreOperatorRequest extends FormRequest
{
    /**
     * Route middleware already checks `operator.create`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sign-in matches usernames lowercased, so the uniqueness check runs on the lowercase form.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => Str::lower($this->input('username'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request. The role and the permissions are capped
     * at what the actor may hand out, so holding `operator.create` never becomes a path to
     * minting a superadmin.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(RbacService $rbacService): array
    {
        $actor = $this->user();
        $actor = $actor instanceof Operator ? $actor : null;

        return [
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:operators,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'string', Rule::in($rbacService->assignableRoles($actor)->map(fn (Role $role): string => (string) $role->name)->all())],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in($rbacService->grantablePermissionNames($actor)->all())],
            'fullname' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:operators,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated form for the service. An unchecked switch is not submitted, so a missing
     * `active` means inactive and missing `permissions` means none.
     *
     * @return array{username: string, password: string, role: string, permissions: list<string>, fullname: string|null, email: string|null, phone: string|null, active: bool}
     */
    public function operatorData(): array
    {
        return [
            'username' => $this->string('username')->toString(),
            'password' => $this->string('password')->toString(),
            'role' => $this->string('role')->toString(),
            'permissions' => $this->permissions(),
            'fullname' => $this->optional('fullname'),
            'email' => $this->optional('email'),
            'phone' => $this->optional('phone'),
            'active' => $this->boolean('active'),
        ];
    }

    /**
     * The picked permission names.
     *
     * @return list<string>
     */
    private function permissions(): array
    {
        $permissions = $this->validated('permissions');

        return is_array($permissions) ? array_values(array_filter($permissions, is_string(...))) : [];
    }

    /**
     * A trimmed text field, null when left empty.
     */
    private function optional(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }
}
