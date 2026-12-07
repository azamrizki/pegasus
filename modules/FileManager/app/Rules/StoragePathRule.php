<?php

namespace Modules\FileManager\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use InvalidArgumentException;
use Modules\FileManager\Support\StoragePath;

/**
 * A path the file manager accepts ({@see StoragePath}): relative, inside the disk root,
 * without traversal segments or control characters.
 */
final readonly class StoragePathRule implements ValidationRule
{
    /**
     * @param  bool  $allowRoot  Whether the empty path (the disk root) is accepted.
     */
    public function __construct(
        private bool $allowRoot = false,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('messages.fileManager.validation.path')->translate();

            return;
        }

        try {
            $this->allowRoot ? StoragePath::directory($value) : StoragePath::entry($value);
        } catch (InvalidArgumentException) {
            $fail('messages.fileManager.validation.path')->translate();
        }
    }
}
