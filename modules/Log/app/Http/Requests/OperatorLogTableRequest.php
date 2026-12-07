<?php

namespace Modules\Log\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of the operator log DataTable and its export: search, event, operator and date range
 * filters, sort and paging. The sort column is whitelisted later by TableSort, the export format by
 * TableExportService.
 */
class OperatorLogTableRequest extends FormRequest
{
    /** Rows per page when the table sends none. */
    public const PER_PAGE = 25;

    /**
     * The route's `can:log-operator.read` middleware already gated the request.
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
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:500'],
            'search' => ['nullable', 'string', 'max:191'],
            'sortColumn' => ['nullable', 'string', 'max:64'],
            'sortDir' => ['nullable', 'string', 'in:asc,desc'],
            'event' => ['nullable', 'string', 'max:64'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'format' => ['nullable', 'string'],
        ];
    }

    /**
     * The validated filters, typed; an empty value means "not filtered".
     *
     * @return array{search: string|null, event: string|null, operator_id: int|null, date_from: string|null, date_to: string|null, sortColumn: string|null, sortDir: string|null}
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            'event' => $this->filled('event') ? $this->string('event')->toString() : null,
            'operator_id' => $this->filled('operator_id') ? $this->integer('operator_id') : null,
            'date_from' => $this->filled('date_from') ? $this->string('date_from')->toString() : null,
            'date_to' => $this->filled('date_to') ? $this->string('date_to')->toString() : null,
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
