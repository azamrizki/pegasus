<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The profile form of the signed-in operator. The username cannot change.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * Every signed-in operator may edit their own profile.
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
            'fullname' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('operators', 'email')->ignore($this->user()?->getAuthIdentifier())],
            'phone' => ['nullable', 'string', 'max:25'],
        ];
    }

    /**
     * The validated form for the service, empty optional fields as null.
     *
     * @return array{fullname: string, email: string|null, phone: string|null}
     */
    public function profileData(): array
    {
        return [
            'fullname' => $this->string('fullname')->trim()->toString(),
            'email' => $this->optional('email'),
            'phone' => $this->optional('phone'),
        ];
    }

    /**
     * A trimmed text field, null when left empty.
     */
    private function optional(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }
}
