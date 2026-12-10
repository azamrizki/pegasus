<?php

namespace Modules\Showcase\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Showcase\Support\ShowcaseProfile;

/**
 * The three-step wizard of the showcase (/showcase/forms): account (name, email), plan (plan, seats) and
 * confirm (agree). Next validates each step's keys through Precognition. Nothing is stored.
 */
class WizardShowcaseRequest extends FormRequest
{
    /** The most seats a team may book. */
    public const MAX_SEATS = 50;

    /**
     * The route's `can:showcase.read` already gated the request.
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
            'plan' => ['required', Rule::in(ShowcaseProfile::PLANS)],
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
            $line = __("messages.showcase.form.wizard.fields.{$field}");
            $attributes[$field] = is_string($line) ? $line : $field;
        }

        return $attributes;
    }
}
