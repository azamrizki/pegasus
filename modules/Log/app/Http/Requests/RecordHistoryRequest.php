<?php

namespace Modules\Log\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of a record's history page: the cursor (`before`, the id of the oldest row already shown).
 */
class RecordHistoryRequest extends FormRequest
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
            'before' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The cursor: only rows with a smaller id are returned; null for the first page.
     */
    public function before(): ?int
    {
        $before = $this->validated('before');

        return $before === null ? null : (int) $before;
    }
}
