<?php

namespace Modules\Notification\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The query string of the bell's history drawer: everything or unread only, and paging.
 */
class NotificationFeedRequest extends FormRequest
{
    /** Items per page when the drawer sends none. */
    public const PER_PAGE = 20;

    /** The most items one page may hold; larger requests are capped, not refused. */
    public const MAX_PER_PAGE = 50;

    /**
     * Any signed-in operator reads his own notifications; the route's `auth` middleware gated the request.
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
            'filter' => ['nullable', 'string', Rule::in(['all', 'unread'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Whether only unread notifications are asked for.
     */
    public function unreadOnly(): bool
    {
        return $this->string('filter')->toString() === 'unread';
    }

    /**
     * Items per page, capped at {@see self::MAX_PER_PAGE}.
     */
    public function perPage(): int
    {
        return min($this->integer('perPage', self::PER_PAGE), self::MAX_PER_PAGE);
    }
}
