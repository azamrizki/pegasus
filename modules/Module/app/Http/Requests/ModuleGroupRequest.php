<?php

namespace Modules\Module\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The create and edit form of a menu group.
 */
class ModuleGroupRequest extends FormRequest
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
        return self::attributeRules();
    }

    /**
     * The rules of the group's attributes, shared with the restore from its history (ModuleGroupHistoryRestorer),
     * so both accept the same values.
     *
     * @return array<string, array<mixed>>
     */
    public static function attributeRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated form as typed values; an unchecked `active` switch is not submitted and means off.
     *
     * @return array{label: string, active: bool}
     */
    public function groupData(): array
    {
        return [
            'label' => $this->string('label')->trim()->toString(),
            'active' => $this->boolean('active'),
        ];
    }
}
