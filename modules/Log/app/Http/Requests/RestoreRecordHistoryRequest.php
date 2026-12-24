<?php

namespace Modules\Log\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A restore from a record's history: the `updated` entry to go back to and which of its fields.
 */
class RestoreRecordHistoryRequest extends FormRequest
{
    /**
     * The permission depends on the record type, so RecordHistoryService checks it.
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
            'entry' => ['required', 'integer', 'min:1'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['required', 'string', 'distinct', 'max:100'],
        ];
    }

    /**
     * The id of the history entry.
     */
    public function entry(): int
    {
        return $this->integer('entry');
    }

    /**
     * The attributes to set back.
     *
     * @return list<string>
     */
    public function fields(): array
    {
        $fields = $this->validated('fields');

        return is_array($fields) ? array_values(array_filter($fields, is_string(...))) : [];
    }
}
