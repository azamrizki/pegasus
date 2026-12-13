<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The sign-up form: name, username, email and a confirmed password. The username is
 * lowercased before validation, as operators store it, so the unique check sees the stored form.
 */
class RegisterRequest extends FormRequest
{
    /**
     * Any guest may sign up while registration is enabled (EnsureRegistrationIsEnabled).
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
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:operators,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:operators,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    /**
     * Field names in the active locale.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => $this->translate('messages.auth.register.name'),
            'username' => $this->translate('messages.auth.username'),
            'email' => $this->translate('messages.auth.register.email'),
            'password' => $this->translate('messages.auth.password'),
        ];
    }

    /**
     * The validated sign-up as operator attributes.
     *
     * @return array{username: string, password: string, fullname: string, email: string}
     */
    public function registrationData(): array
    {
        return [
            'username' => $this->string('username')->toString(),
            'password' => $this->string('password')->toString(),
            'fullname' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
        ];
    }

    /**
     * Lowercase the username before it is validated.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => Str::lower($this->input('username'))]);
        }
    }

    /**
     * One translated field name.
     */
    private function translate(string $key): string
    {
        $label = __($key);

        return is_string($label) ? $label : $key;
    }
}
