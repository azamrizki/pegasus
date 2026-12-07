<?php

namespace Modules\Operator\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Operator\Services\OperatorService;

/**
 * A bulk action on the rows selected in the operator table.
 */
class BulkOperatorRequest extends FormRequest
{
    /**
     * Route middleware already checks `operator.update`; a bulk delete also needs
     * `operator.delete`. The service checks each row.
     */
    public function authorize(): bool
    {
        return $this->input('type') !== OperatorService::BULK_DELETE || $this->user()?->can('operator.delete') === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'array', 'min:1'],
            'id.*' => ['integer', 'exists:operators,id'],
            'type' => ['required', Rule::in([OperatorService::BULK_UPDATE, OperatorService::BULK_DELETE])],
            'active' => [Rule::requiredIf($this->input('type') === OperatorService::BULK_UPDATE), 'boolean'],
        ];
    }

    /**
     * The selected operator ids.
     *
     * @return list<int>
     */
    public function ids(): array
    {
        $ids = $this->validated('id');

        return is_array($ids) ? array_values(array_map(intval(...), array_filter($ids, is_numeric(...)))) : [];
    }

    /**
     * The bulk action.
     *
     * @return OperatorService::BULK_*
     */
    public function type(): string
    {
        return $this->string('type')->toString() === OperatorService::BULK_DELETE ? OperatorService::BULK_DELETE : OperatorService::BULK_UPDATE;
    }
}
