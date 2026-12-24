<?php

namespace Modules\Module\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The create and edit form of a menu entry. A sub-menu names a top-level parent and inherits
 * its place; a top-level entry names its group instead.
 */
class ModuleRequest extends FormRequest
{
    /**
     * Access is decided by the route's `can:` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. Only live top-level entries can be a
     * parent, and an entry is never its own parent, so the menu stays two levels deep.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $parent = ['nullable', 'integer', Rule::exists('modules', 'id')->whereNull('parent_id')->whereNull('deleted_at')];

        if ($this->editedId() !== null) {
            $parent[] = Rule::notIn([$this->editedId()]);
        }

        return [
            'parent_id' => $parent,
            'module_groups_id' => ['nullable', 'integer', 'required_without:parent_id', Rule::exists('module_groups', 'id')->whereNull('deleted_at')],
            ...self::attributeRules(),
            'permission' => ['nullable', 'array'],
            'permission.*' => ['string', 'distinct', Rule::exists('permissions', 'name')],
        ];
    }

    /**
     * The rules of the entry's own scalar attributes, shared with the restore from its history
     * (ModuleHistoryRestorer), so both accept the same values.
     *
     * @return array<string, array<mixed>>
     */
    public static function attributeRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:100'],
            'url' => ['nullable', 'string', 'max:255'],
            'route_name' => ['nullable', 'string', 'max:100'],
            'external' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated form as typed values. An unchecked switch is not submitted, so a missing
     * `external` or `active` means off.
     *
     * @return array{parent_id: int|null, module_groups_id: int|null, name: string, label: string, icon: string|null, url: string|null, route_name: string|null, permission: list<string>, external: bool, active: bool}
     */
    public function moduleData(): array
    {
        $permission = $this->validated('permission');

        return [
            'parent_id' => $this->filled('parent_id') ? $this->integer('parent_id') : null,
            'module_groups_id' => $this->filled('module_groups_id') ? $this->integer('module_groups_id') : null,
            'name' => $this->string('name')->trim()->toString(),
            'label' => $this->string('label')->trim()->toString(),
            'icon' => $this->optionalString('icon'),
            'url' => $this->optionalString('url'),
            'route_name' => $this->optionalString('route_name'),
            'permission' => is_array($permission) ? array_values(array_filter($permission, is_string(...))) : [],
            'external' => $this->boolean('external'),
            'active' => $this->boolean('active'),
        ];
    }

    /**
     * The id of the entry being edited, or null on the create form.
     */
    private function editedId(): ?int
    {
        $id = $this->route('id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * A trimmed text field, or null when it was left empty.
     */
    private function optionalString(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }
}
