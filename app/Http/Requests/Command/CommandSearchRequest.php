<?php

namespace App\Http\Requests\Command;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The term of a command palette record search.
 */
class CommandSearchRequest extends FormRequest
{
    /**
     * Every signed-in operator may search; each group checks its own permission.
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
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * The typed term, trimmed ('' when missing).
     */
    public function term(): string
    {
        return trim($this->string('q')->toString());
    }
}
