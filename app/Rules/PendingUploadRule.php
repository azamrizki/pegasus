<?php

namespace App\Rules;

use App\Models\Operator;
use App\Services\UploadService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * An upload token from `POST /uploads/presign` whose object the browser has uploaded: issued to `$operator`,
 * not expired, within `$maxKb` and of one of `$mimes`. A value listed in `$allowExisting` (the paths the record
 * already stores) passes unchanged, so an edit form can submit the files it kept.
 *
 * The FormRequest hands in the service and the signed-in operator, since a rule is built with `new`:
 *
 * ```php
 * public function rules(UploadService $uploadService): array
 * {
 *     $rule = new PendingUploadRule($uploadService, $this->user(), maxKb: 2048, mimes: ['image/*'], allowExisting: $this->route('brand')?->logo);
 *
 *     return ['logo' => ['nullable', 'string', $rule]];   // many files: 'photos' => ['array', 'max:5'], 'photos.*' => ['string', $rule]
 * }
 * ```
 */
final readonly class PendingUploadRule implements ValidationRule
{
    /**
     * @param  int|null  $maxKb  The largest file in kilobytes; null takes `uploads.max_size_kb`.
     * @param  list<string>  $mimes  MIME types (`application/pdf`), families (`image/*`) or extensions (`pdf`); empty accepts all.
     * @param  string|list<string>|null  $allowExisting  Stored paths accepted as they are.
     */
    public function __construct(
        private UploadService $uploadService,
        private Operator $operator,
        private ?int $maxKb = null,
        private array $mimes = [],
        private string|array|null $allowExisting = null,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('messages.upload.invalid')->translate();

            return;
        }

        if (in_array($value, (array) $this->allowExisting, true)) {
            return;
        }

        $pendingUpload = $this->uploadService
            ->resolve($value, $this->operator);

        if ($pendingUpload === null) {
            $fail('messages.upload.invalid')->translate();

            return;
        }

        $maxSizeKb = $this->uploadService
            ->maxSizeKb();
        $maxKb = $this->maxKb ?? $maxSizeKb;

        if ($pendingUpload->size > $maxKb * 1024) {
            $fail('messages.upload.tooLarge')->translate(['max' => (string) $maxKb]);

            return;
        }

        if (! $pendingUpload->matches($this->mimes)) {
            $fail('messages.upload.type')->translate(['types' => implode(', ', $this->mimes)]);
        }
    }
}
