<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A two-factor code: a TOTP code from the authenticator, or a recovery code at the sign-in challenge.
 */
class TwoFactorCodeRequest extends FormRequest
{
    /**
     * Access is decided by the route (pending challenge or signed-in operator).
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
            'code' => ['required', 'string', 'max:64'],
        ];
    }
}
