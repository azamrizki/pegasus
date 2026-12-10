<?php

namespace Modules\Auth\Http\Requests;

use App\Services\PinService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Setting or changing the PIN, confirmed with the current password so a hijacked session cannot
 * replace it.
 */
class UpdatePinRequest extends FormRequest
{
    /**
     * The action only ever touches the signed-in operator's own account.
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
            'current_password' => ['required', 'string', 'current_password'],
            'pin' => ['required', 'string', 'digits:'.PinService::LENGTH, 'confirmed'],
        ];
    }
}
