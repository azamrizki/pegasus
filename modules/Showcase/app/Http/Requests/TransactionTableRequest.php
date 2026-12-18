<?php

namespace Modules\Showcase\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Showcase\Support\ShowcaseTransactions;

/**
 * The query string of the table showcase's DataTable (/showcase/table).
 *
 * @phpstan-type TransactionFilters array{
 *     search: string|null,
 *     period: string|null,
 *     status: string|null,
 *     type: string|null,
 *     bank: string|null,
 *     amount_min: int|null,
 *     amount_max: int|null,
 *     sortColumn: string|null,
 *     sortDir: string|null
 * }
 */
class TransactionTableRequest extends FormRequest
{
    /** Rows per page when the table does not say. */
    public const PER_PAGE = 25;

    /** The period filter's choices. */
    public const PERIODS = ['today', 'yesterday', '7d', '30d'];

    /**
     * The route's `can:showcase.read` already gated the request.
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
            'archive' => ['nullable', 'in:true,false,1,0'],
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'status' => ['nullable', Rule::in(ShowcaseTransactions::STATUSES)],
            'type' => ['nullable', Rule::in(ShowcaseTransactions::TYPES)],
            'bank' => ['nullable', Rule::in(ShowcaseTransactions::BANKS)],
            'amount_min' => ['nullable', 'integer', 'min:0'],
            'amount_max' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * The table view; a cleared filter is null.
     *
     * @return TransactionFilters
     */
    public function filters(): array
    {
        return [
            'search' => $this->filled('search') ? $this->string('search')->toString() : null,
            'period' => $this->filled('period') ? $this->string('period')->toString() : null,
            'status' => $this->filled('status') ? $this->string('status')->toString() : null,
            'type' => $this->filled('type') ? $this->string('type')->toString() : null,
            'bank' => $this->filled('bank') ? $this->string('bank')->toString() : null,
            'amount_min' => $this->filled('amount_min') ? $this->integer('amount_min') : null,
            'amount_max' => $this->filled('amount_max') ? $this->integer('amount_max') : null,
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
     * The page asked for.
     */
    public function page(): int
    {
        return max(1, $this->integer('page', 1));
    }
}
