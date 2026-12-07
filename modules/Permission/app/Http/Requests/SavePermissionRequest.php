<?php

namespace Modules\Permission\Http\Requests;

use App\Models\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The permission form, for both create and update.
 */
class SavePermissionRequest extends FormRequest
{
    /**
     * The route's `can:permission.create` / `can:permission.update` middleware already gated the request.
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
            'name' => ['required', 'string', 'max:100', Rule::unique(Permission::class, 'name')->ignore($this->route('permission'))],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $line = __('messages.permission.fields.name');

        return ['name' => is_string($line) ? $line : 'name'];
    }

    /**
     * The validated permission name.
     */
    public function permissionName(): string
    {
        return $this->string('name')->trim()->toString();
    }
}
