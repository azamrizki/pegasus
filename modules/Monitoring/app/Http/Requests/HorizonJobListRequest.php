<?php

namespace Modules\Monitoring\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The query string of one page of a Horizon job list: the list index to continue after.
 */
class HorizonJobListRequest extends FormRequest
{
    /**
     * The route's `can:horizon.read` middleware already gated the request.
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
            'starting_at' => ['nullable', 'integer', 'min:-1'],
        ];
    }

    /**
     * The list index the page continues after; null (or -1, as Horizon's own dashboard sends) starts at the newest.
     */
    public function afterIndex(): ?int
    {
        $index = $this->filled('starting_at') ? $this->integer('starting_at') : -1;

        return $index < 0 ? null : $index;
    }
}
