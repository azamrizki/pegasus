<?php

namespace Modules\Permission\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of the permission DataTable and its export: search, action filter, sort and paging.
 * The sort column is whitelisted later by TableSort, the export format by TableExportService.
 */
class PermissionTableRequest extends FormRequest
{
    /** Rows per page when the table sends none. */
    public const PER_PAGE = 25;

    /**
     * The route's `can:permission.read` middleware already gated the request.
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
            'action' => ['nullable', 'string', 'max:64', 'alpha_dash'],
            'sortColumn' => ['nullable', 'string', 'max:64'],
            'sortDir' => ['nullable', 'string', 'max:4'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * The validated filters, typed; an empty value means "not filtered".
     *
     * @return array{search: string|null, action: string|null, sortColumn: string|null, sortDir: string|null}
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            'action' => $this->filled('action') ? $this->string('action')->toString() : null,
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
