<?php

namespace Modules\Module\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new sibling order for one level of the menu: the groups, the top-level entries of one
 * group, or the sub-menus of one parent.
 */
class ReorderModuleRequest extends FormRequest
{
    /**
     * Access is decided by the route's `can:` middleware.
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
            'scope' => ['required', 'string', 'in:group,module,child'],
            'container_id' => ['nullable', 'integer', 'required_unless:scope,group'],
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * Which level is reordered.
     *
     * @return 'group'|'module'|'child'
     */
    public function scope(): string
    {
        return match ($this->string('scope')->toString()) {
            'module' => 'module',
            'child' => 'child',
            default => 'group',
        };
    }

    /**
     * The group id (scope `module`) or parent module id (scope `child`); null for scope `group`.
     */
    public function containerId(): ?int
    {
        return $this->scope() === 'group' || ! $this->filled('container_id') ? null : $this->integer('container_id');
    }

    /**
     * The sibling ids in their new order.
     *
     * @return list<int>
     */
    public function orderedIds(): array
    {
        $ids = $this->validated('ordered_ids');

        return is_array($ids) ? array_values(array_map(intval(...), array_filter($ids, is_numeric(...)))) : [];
    }
}
