<?php

namespace Modules\Showcase\Http\Requests;

use App\Models\Operator;
use App\Rules\PendingUploadRule;
use App\Services\UploadService;
use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Showcase\Support\ShowcaseProfile;

/**
 * The profile form of the showcase (/showcase/forms): one realistic rule set per element of the form kit, so the
 * page shows live Precognition validation, server errors, uploads and nested fields. Nothing is stored.
 */
class ProfileShowcaseRequest extends FormRequest
{
    /** The largest avatar in kilobytes. */
    public const AVATAR_MAX_KB = 2048;

    /** How many attachments the profile holds at most. */
    public const MAX_ATTACHMENTS = 3;

    /** The most characters the "about" HTML may hold. */
    public const ABOUT_MAX = 20000;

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
        $attachmentRule = new PendingUploadRule($uploadService, $operator, maxKb: 5120, mimes: ['application/pdf', 'image/*'], allowExisting: ShowcaseProfile::EXISTING_ATTACHMENT);

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'website' => ['nullable', 'url:http,https', 'max:191'],
            'age' => ['required', 'integer', 'min:18', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
            'change_password' => ['boolean'],
            'password' => ['exclude_unless:change_password,true', 'required', 'string', 'min:8', 'confirmed'],

            'country' => ['required', Rule::in(array_keys(ShowcaseProfile::COUNTRIES))],
            'city' => ['required', Rule::in(array_keys(ShowcaseProfile::CITIES))],
            'skills' => ['required', 'array', 'min:1', 'max:5'],
            'skills.*' => ['string', 'distinct', Rule::in(array_keys(ShowcaseProfile::SKILLS))],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'distinct', 'max:30'],
            'plan' => ['required', Rule::in(ShowcaseProfile::PLANS)],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', 'distinct', Rule::in(ShowcaseProfile::CHANNELS)],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['string', 'distinct', Rule::in(ShowcaseProfile::DAYS)],
            'newsletter' => ['boolean'],
            'terms' => ['accepted'],
            'experience' => ['required', 'integer', 'min:0', 'max:40'],
            'salary_range' => ['required', 'array', 'size:2'],
            'salary_range.*' => ['integer', 'min:0', 'max:100'],
            'salary_range.1' => ['gte:salary_range.0'],

            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'leave_start' => ['nullable', 'required_with:leave_end', 'date_format:Y-m-d'],
            'leave_end' => ['nullable', 'required_with:leave_start', 'date_format:Y-m-d', 'after_or_equal:leave_start'],
            'meeting_time' => ['required', 'date_format:H:i'],
            'publish_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'pin' => ['required', 'digits:6'],
            'voucher' => ['nullable', 'string', 'alpha_num:ascii', 'size:8'],

            'avatar' => ['nullable', 'string', $avatarRule],
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['string', 'distinct', $attachmentRule],
            'about' => ['required', 'string', 'max:'.self::ABOUT_MAX],

            'address' => ['required', 'array'],
            'address.street' => ['required', 'string', 'max:191'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.postal_code' => ['nullable', 'digits:5'],
            'contacts' => ['required', 'array', 'min:1', 'max:5'],
            'contacts.*.name' => ['required', 'string', 'max:100'],
            'contacts.*.email' => ['required', 'email', 'max:191'],
            'contacts.*.relation' => ['required', Rule::in(ShowcaseProfile::RELATIONS)],
            'source' => ['required', Rule::in(['showcase'])],
        ];
    }

    /**
     * The editor sends markup even when the reader sees nothing (`<p> </p>`): such text counts as empty.
     * Precognition validates only the fields it was asked for, so the check runs only when `about` is one.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $rules = $validator->getRules();

                if (! array_key_exists('about', $rules) || $validator->errors()->has('about')) {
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
        $attributes = [];

        foreach (['name', 'email', 'website', 'age', 'bio', 'password', 'country', 'city', 'skills', 'tags', 'plan', 'channels', 'days', 'terms', 'experience', 'pin', 'voucher', 'avatar', 'attachments', 'about', 'address', 'contacts'] as $field) {
            $attributes[$field] = $this->translate("messages.showcase.form.fields.{$field}");
        }

        return $attributes + [
            'skills.*' => $this->translate('messages.showcase.form.fields.skills'),
            'tags.*' => $this->translate('messages.showcase.form.fields.tags'),
            'channels.*' => $this->translate('messages.showcase.form.fields.channels'),
            'days.*' => $this->translate('messages.showcase.form.fields.days'),
            'salary_range' => $this->translate('messages.showcase.form.fields.salaryRange'),
            'salary_range.0' => $this->translate('messages.showcase.form.fields.salaryFrom'),
            'salary_range.1' => $this->translate('messages.showcase.form.fields.salaryTo'),
            'change_password' => $this->translate('messages.showcase.form.fields.changePassword'),
            'birth_date' => $this->translate('messages.showcase.form.fields.birthDate'),
            'leave_start' => $this->translate('messages.showcase.form.fields.leaveStart'),
            'leave_end' => $this->translate('messages.showcase.form.fields.leaveEnd'),
            'meeting_time' => $this->translate('messages.showcase.form.fields.meetingTime'),
            'publish_at' => $this->translate('messages.showcase.form.fields.publishAt'),
            'attachments.*' => $this->translate('messages.showcase.form.fields.attachments'),
            'address.street' => $this->translate('messages.showcase.form.fields.street'),
            'address.city' => $this->translate('messages.showcase.form.fields.addressCity'),
            'address.postal_code' => $this->translate('messages.showcase.form.fields.postalCode'),
            'contacts.*.name' => $this->translate('messages.showcase.form.fields.contactName'),
            'contacts.*.email' => $this->translate('messages.showcase.form.fields.contactEmail'),
            'contacts.*.relation' => $this->translate('messages.showcase.form.fields.relation'),
        ];
    }

    /**
     * The name the profile was saved under, for the flash message.
     */
    public function profileName(): string
    {
        return $this->string('name')->trim()->toString();
    }

    /**
     * The "about" text cleaned down to the markup the editor may produce: what a real form would store.
     */
    public function about(): string
    {
        return RichText::sanitize($this->string('about')->toString());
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
