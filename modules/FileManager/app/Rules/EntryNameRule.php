<?php

namespace Modules\FileManager\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;
use Modules\FileManager\Support\StoragePath;

/**
 * A single file or folder name: no separators, no `.`/`..`, no control characters, and
 * not the hidden folder marker. For an uploaded file the client's original name is checked,
 * since uploads keep it.
 */
final readonly class EntryNameRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = $value instanceof UploadedFile ? $value->getClientOriginalName() : $value;

        if (! is_string($name) || ! StoragePath::isValidName($name)) {
            $fail('messages.fileManager.validation.name')->translate();
        }
    }
}
