<?php

namespace Modules\Module\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of a DataTable page and of its export: search, active filter, archive
 * switch, sort and paging. Unknown sort columns are not refused here: TableSort falls back
 * to the default column.
 */
class TableRequest extends FormRequest
{
    /** Largest page a table may ask for. */
    public const MAX_PER_PAGE = 500;

    /** Page size when none is asked for. */
    public const DEFAULT_PER_PAGE = 25;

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
            'search' => ['nullable', 'string', 'max:191'],
            'active' => ['nullable', 'in:true,false,1,0'],
            'archive' => ['nullable', 'in:true,false,1,0'],
            'sortColumn' => ['nullable', 'string', 'max:64'],
            'sortDir' => ['nullable', 'string', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'format' => ['nullable', 'string'],
        ];
    }

    /**
     * The filters the table query understands.
     *
     * @return array{search: string|null, active: bool|null, archive: bool, sortColumn: string|null, sortDir: string|null}
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            'active' => $this->filled('active') ? $this->boolean('active') : null,
            'archive' => $this->boolean('archive'),
            'sortColumn' => $this->filled('sortColumn') ? $this->string('sortColumn')->toString() : null,
            'sortDir' => $this->filled('sortDir') ? $this->string('sortDir')->toString() : null,
        ];
    }

    /**
     * Rows per page.
     */
    public function perPage(): int
    {
        return $this->integer('perPage', self::DEFAULT_PER_PAGE);
    }

    /**
     * The export format; TableExportService refuses anything but csv and xlsx.
     */
    public function exportFormat(): string
    {
        return $this->string('format', 'csv')->toString();
    }
}
