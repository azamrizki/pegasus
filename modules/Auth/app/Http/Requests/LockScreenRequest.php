<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Locking the screen. `url` is the page to return to after unlocking: a path on this site only.
 */
class LockScreenRequest extends FormRequest
{
    /**
     * Every signed-in operator may lock their own screen.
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
            'url' => ['nullable', 'string', 'max:2048', 'regex:#^/(?![/\\\\])#'],
        ];
    }
}
