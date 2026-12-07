<?php

namespace Modules\FileManager\Support;

use InvalidArgumentException;

/**
 * A path on the file manager's disk, normalised and confined to the disk root.
 *
 * Paths are relative, `/`-separated and never leave the root: absolute paths, empty
 * segments, `.` and `..` segments, backslashes, control characters (null bytes
 * included) and over-long names are rejected instead of being repaired, so what the
 * client sends is exactly what the disk sees. The empty path is the disk root.
 */
final readonly class StoragePath
{
    /** Longest accepted path, in bytes (the S3 object key limit). */
    public const MAX_LENGTH = 1024;

    /** Longest accepted segment, in bytes (common filesystem limit). */
    public const MAX_SEGMENT_LENGTH = 255;

    /** Empty object written to materialise a folder on S3, hidden from listings. */
    public const FOLDER_MARKER = '.keep';

    private function __construct(
        public string $value,
    ) {}

    /**
     * The disk root.
     */
    public static function root(): self
    {
        return new self('');
    }

    /**
     * Parse a directory path, where the empty string (or null) is the disk root.
     *
     * @throws InvalidArgumentException When the path is unsafe.
     */
    public static function directory(?string $path): self
    {
        if ($path === null || $path === '') {
            return self::root();
        }

        return self::entry($path);
    }

    /**
     * Parse the path of a file or folder below the root; the root itself is refused.
     *
     * @throws InvalidArgumentException When the path is empty or unsafe.
     */
    public static function entry(?string $path): self
    {
        if ($path === null || $path === '' || strlen($path) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('Invalid path.');
        }

        foreach (explode('/', $path) as $segment) {
            self::assertName($segment);
        }

        return new self($path);
    }

    /**
     * Parse an entry path, or return null when it is unsafe.
     */
    public static function tryEntry(?string $path): ?self
    {
        try {
            return self::entry($path);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Whether a single file or folder name is safe: no separators, no `.`/`..`, no
     * control characters, not the folder marker, valid UTF-8, at most 255 bytes.
     */
    public static function isValidName(string $name): bool
    {
        try {
            self::assertName($name);
        } catch (InvalidArgumentException) {
            return false;
        }

        return $name !== self::FOLDER_MARKER;
    }

    /**
     * The entry named `$name` inside this directory.
     *
     * @throws InvalidArgumentException When the name is unsafe or the result is too long.
     */
    public function child(string $name): self
    {
        if (! self::isValidName($name)) {
            throw new InvalidArgumentException('Invalid name.');
        }

        return self::entry($this->isRoot() ? $name : $this->value.'/'.$name);
    }

    /**
     * The directory holding this entry (the root for a top-level entry).
     */
    public function parent(): self
    {
        $slash = strrpos($this->value, '/');

        return $slash === false ? self::root() : new self(substr($this->value, 0, $slash));
    }

    /**
     * The last segment: the file or folder name.
     */
    public function name(): string
    {
        $slash = strrpos($this->value, '/');

        return $slash === false ? $this->value : substr($this->value, $slash + 1);
    }

    /**
     * Whether this is the disk root.
     */
    public function isRoot(): bool
    {
        return $this->value === '';
    }

    /**
     * The cumulative crumbs from the root down to this directory.
     *
     * @return list<array{name: string, path: string}>
     */
    public function breadcrumb(): array
    {
        if ($this->isRoot()) {
            return [];
        }

        $crumbs = [];
        $path = '';

        foreach (explode('/', $this->value) as $segment) {
            $path = $path === '' ? $segment : $path.'/'.$segment;
            $crumbs[] = ['name' => $segment, 'path' => $path];
        }

        return $crumbs;
    }

    /**
     * Refuse a segment that is empty, relative, separated, binary or too long.
     *
     * @throws InvalidArgumentException
     */
    private static function assertName(string $segment): void
    {
        $unsafe = $segment === ''
            || $segment === '.'
            || $segment === '..'
            || strlen($segment) > self::MAX_SEGMENT_LENGTH
            || str_contains($segment, '/')
            || str_contains($segment, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $segment) === 1
            || ! mb_check_encoding($segment, 'UTF-8');

        if ($unsafe) {
            throw new InvalidArgumentException('Invalid path segment.');
        }
    }
}
