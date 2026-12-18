<?php

namespace Modules\Operator\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of the operator DataTable and its export.
 */
class OperatorTableRequest extends FormRequest
{
    /** Rows per page when the table does not say. */
    public const PER_PAGE = 25;

    /**
     * Route middleware already checks `operator.read`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request. The export format is checked by the
     * export service, which answers 422 for an unknown one.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:500'],
            'search' => ['nullable', 'string', 'max:191'],
            'sortColumn' => ['nullable', 'string', 'max:64'],
            'sortDir' => ['nullable', 'string', 'in:asc,desc'],
            'archive' => ['nullable', 'in:true,false,1,0'],
            'active' => ['nullable', 'in:true,false,1,0'],
            'format' => ['nullable', 'string'],
        ];
    }

    /**
     * The table view: search, archive switch, active filter (null when cleared) and sort.
     *
     * @return array{search: string|null, archive: bool, active: bool|null, sortColumn: string|null, sortDir: string|null}
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->toString() : null,
            'archive' => $this->boolean('archive'),
            'active' => $this->filled('active') ? $this->boolean('active') : null,
            'sortColumn' => $this->filled('sortColumn') ? $this->string('sortColumn')->toString() : null,
            'sortDir' => $this->filled('sortDir') ? $this->string('sortDir')->toString() : null,
        ];
    }

    /**
     * Rows per page.
     */
    public function perPage(): int
    {
        return $this->integer('perPage', self::PER_PAGE);
    }

    /**
     * The export format, CSV unless asked otherwise.
     */
    public function exportFormat(): string
    {
        return $this->string('format', 'csv')->toString();
    }
}
