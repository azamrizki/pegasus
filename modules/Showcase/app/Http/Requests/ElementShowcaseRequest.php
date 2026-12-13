<?php

namespace Modules\Showcase\Http\Requests;

use App\Models\Operator;
use App\Rules\PendingUploadRule;
use App\Services\UploadService;
use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The request behind the element examples of the showcase (/showcase/elements) that talk to the server: live
 * validation (Precognition), direct uploads and rich text. Every key is optional (`sometimes`), so an example form
 * sends only its own fields and the rules of the others stay out of the way. Nothing is stored.
 */
class ElementShowcaseRequest extends FormRequest
{
    /** The largest avatar in kilobytes. */
    public const AVATAR_MAX_KB = 2048;

    /** How many attachments one form sends at most. */
    public const MAX_ATTACHMENTS = 3;

    /** Usernames the server refuses, a rule only the server knows. */
    public const RESERVED_USERNAMES = ['admin', 'root', 'superadmin'];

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
    public function rules(UploadService $uploadService): array
    {
        $operator = $this->operator();
        $avatarRule = new PendingUploadRule($uploadService, $operator, maxKb: self::AVATAR_MAX_KB, mimes: ['image/*']);
        $attachmentRule = new PendingUploadRule($uploadService, $operator, maxKb: 5120, mimes: ['application/pdf', 'image/*']);

        return [
            'username' => ['sometimes', 'required', 'string', 'alpha_dash:ascii', 'min:3', 'max:30', 'not_in:'.implode(',', self::RESERVED_USERNAMES)],
            'email' => ['sometimes', 'required', 'email', 'max:191'],
            'website' => ['sometimes', 'nullable', 'url:http,https', 'max:191'],
            'avatar' => ['sometimes', 'nullable', 'string', $avatarRule],
            'attachments' => ['sometimes', 'nullable', 'array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['string', 'distinct', $attachmentRule],
            'about' => ['sometimes', 'required', 'string', 'max:20000'],
        ];
    }

    /**
     * The editor sends markup even when the reader sees nothing (`<p> </p>`): such text counts as empty. Runs only when
     * the example sent `about` and it is among the fields being validated (Precognition validates the fields it was
     * asked for).
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $rules = $validator->getRules();

                if (! array_key_exists('about', $rules) || ! $this->exists('about') || $validator->errors()->has('about')) {
                    return;
                }

                if (RichText::isEmpty($this->string('about')->toString())) {
                    $validator->errors()->add('about', $this->translate('validation.required', ['attribute' => $validator->getDisplayableAttribute('about')]));
                }
            },
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'username' => $this->translate('messages.showcase.form.fields.username'),
            'email' => $this->translate('messages.showcase.form.fields.email'),
            'website' => $this->translate('messages.showcase.form.fields.website'),
            'avatar' => $this->translate('messages.showcase.form.fields.avatar'),
            'attachments' => $this->translate('messages.showcase.form.fields.attachments'),
            'attachments.*' => $this->translate('messages.showcase.form.fields.attachments'),
            'about' => $this->translate('messages.showcase.form.fields.about'),
        ];
    }

    /**
     * The top-level keys the server validated, for the flash message.
     *
     * @return list<string>
     */
    public function checkedFields(): array
    {
        return array_keys($this->validated());
    }

    /**
     * The signed-in operator the uploads must belong to; the route sits behind `auth`.
     */
    private function operator(): Operator
    {
        $operator = $this->user();

        if (! $operator instanceof Operator) {
            abort(403);
        }

        return $operator;
    }

    /**
     * A translated line as a string, the key when it is missing.
     *
     * @param  array<string, string>  $replace
     */
    private function translate(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }
}
