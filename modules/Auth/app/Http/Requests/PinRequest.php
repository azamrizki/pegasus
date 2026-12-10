<?php

namespace Modules\Auth\Http\Requests;

use App\Services\PinService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A PIN entered on the confirm dialog or the lock screen.
 */
class PinRequest extends FormRequest
{
    /**
     * The PIN is always the signed-in operator's own.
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
            'pin' => ['required', 'string', 'digits:'.PinService::LENGTH],
        ];
    }
}
