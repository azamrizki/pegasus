<?php

namespace Modules\Notification\Http\Requests;

use App\Models\Notification;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The query string of the notification DataTable and its export: search, type / audience / read-state filters,
 * sort and paging. The sort column is whitelisted later by TableSort, the export format by TableExportService.
 */
class NotificationTableRequest extends FormRequest
{
    /** Rows per page when the table sends none. */
    public const PER_PAGE = 25;

    /**
     * The route's `can:notification.read` middleware already gated the request.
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
            'type' => ['nullable', 'string', 'max:32'],
            'target' => ['nullable', 'string', Rule::in([Notification::TARGET_GLOBAL, Notification::TARGET_OPERATOR])],
            'state' => ['nullable', 'string', Rule::in(['unread'])],
            'sortColumn' => ['nullable', 'string', 'max:64'],
            'sortDir' => ['nullable', 'string', 'max:4'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * The validated filters, typed; an empty value means "not filtered".
     *
     * @return array{search: string|null, type: string|null, target: string|null, unread: true|null, sortColumn: string|null, sortDir: string|null}
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            'type' => $this->filled('type') ? $this->string('type')->toString() : null,
            'target' => $this->filled('target') ? $this->string('target')->toString() : null,
            'unread' => $this->string('state')->toString() === 'unread' ? true : null,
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
