<?php

namespace Modules\Auth\Http\Requests;

use App\Services\PinService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The idle minutes before the screen locks itself, one of {@see PinService::LOCK_AFTER_OPTIONS}.
 */
class UpdateLockAfterRequest extends FormRequest
{
    /**
     * Every signed-in operator may change their own preferences.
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
            'lock_after' => ['required', 'integer', Rule::in(PinService::LOCK_AFTER_OPTIONS)],
        ];
    }
}
