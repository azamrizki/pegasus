<?php

namespace App\Http\Requests;

use App\Support\DemoProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The three-step wizard of the form demo (/demo/form): account (name, email), plan (plan, seats) and
 * confirm (agree). Next validates each step's keys through Precognition. Nothing is stored.
 */
class DemoWizardRequest extends FormRequest
{
    /** The most seats a team may book. */
    public const MAX_SEATS = 50;

    /**
     * Any signed-in operator may try the demo.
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
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'plan' => ['required', Rule::in(DemoProfile::PLANS)],
            'seats' => ['required', 'integer', 'min:1', 'max:'.self::MAX_SEATS],
            'agree' => ['accepted'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (['name', 'email', 'plan', 'seats', 'agree'] as $field) {
            $line = __("messages.demoForm.wizard.fields.{$field}");
            $attributes[$field] = is_string($line) ? $line : $field;
        }

        return $attributes;
    }
}
