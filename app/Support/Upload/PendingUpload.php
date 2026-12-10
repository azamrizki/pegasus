<?php

namespace App\Support\Upload;

use Carbon\CarbonImmutable;

/**
 * An object the browser uploaded under the temporary prefix and the token it was signed for: where it lies,
 * what the browser called it, its real size on the disk and who may save it until when.
 */
final readonly class PendingUpload
{
    public function __construct(
        public string $key,
        public string $uuid,
        public string $name,
        public string $mime,
        public int $size,
        public int $operatorId,
        public CarbonImmutable $expiresAt,
    ) {}

    /**
     * The lower-case extension of the original name, empty when it has none.
     */
    public function extension(): string
    {
        return mb_strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    /**
     * Whether the file matches one of `$types`: a MIME type (`application/pdf`), a MIME family (`image/*`)
     * or an extension (`pdf`, `.pdf`). An empty list accepts everything.
     *
     * @param  list<string>  $types
     */
    public function matches(array $types): bool
    {
        if ($types === []) {
            return true;
        }

        $mime = mb_strtolower($this->mime);
        $extension = $this->extension();

        foreach ($types as $type) {
            $type = mb_strtolower(trim($type));

            $isMatch = match (true) {
                str_ends_with($type, '/*') => str_starts_with($mime, substr($type, 0, -1)),
                str_contains($type, '/') => $mime === $type,
                default => $extension !== '' && $extension === ltrim($type, '.'),
            };

            if ($isMatch) {
                return true;
            }
        }

        return false;
    }
}
