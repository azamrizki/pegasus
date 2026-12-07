<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Env;

/**
 * Canonical semantic version of the application.
 *
 * The number lives in `version.json` at the repository root so every machine,
 * container and CI run reads the same value. The commit hash is resolved by
 * reading the `.git` directory directly — no subprocess, and simply null on a
 * deploy artifact shipped without git history.
 */
class Version
{
    /** Strict `MAJOR.MINOR.PATCH` — pre-release and build metadata are not used. */
    protected const PATTERN = '/^(\d+)\.(\d+)\.(\d+)$/';

    /** @var array<mixed>|null */
    protected static ?array $manifest = null;

    protected static bool $commitResolved = false;

    protected static ?string $commit = null;

    /**
     * Absolute path of the version manifest.
     */
    public static function path(): string
    {
        return base_path('version.json');
    }

    /**
     * Current version number, falling back to the APP_VERSION override.
     */
    public static function number(): string
    {
        $version = static::manifest()['version'] ?? null;

        if (is_string($version)) {
            return $version;
        }

        $fallback = Env::get('APP_VERSION', '1.0.0');

        return is_string($fallback) ? $fallback : '1.0.0';
    }

    /**
     * Release timestamp of the current version, as a plain `Y-m-d H:i:s` string.
     */
    public static function releasedAt(): ?string
    {
        $releasedAt = static::manifest()['released_at'] ?? null;

        return is_string($releasedAt) ? $releasedAt : null;
    }

    /**
     * Short commit hash of the checked-out tree, or null when `.git` is absent.
     */
    public static function commit(): ?string
    {
        if (static::$commitResolved) {
            return static::$commit;
        }

        static::$commitResolved = true;

        return static::$commit = static::resolveCommit();
    }

    /**
     * Everything the client needs to render a build identifier.
     *
     * @return array{version: string, commit: string|null, released_at: string|null}
     */
    public static function payload(): array
    {
        return [
            'version' => static::number(),
            'commit' => static::commit(),
            'released_at' => static::releasedAt(),
        ];
    }

    /**
     * Split a version string into its numeric parts.
     *
     * @return array{major: int, minor: int, patch: int}
     *
     * @throws \InvalidArgumentException when the string is not `MAJOR.MINOR.PATCH`
     */
    public static function parse(string $number): array
    {
        if (! preg_match(static::PATTERN, trim($number), $matches)) {
            throw new \InvalidArgumentException("Invalid semantic version: {$number}");
        }

        return [
            'major' => (int) $matches[1],
            'minor' => (int) $matches[2],
            'patch' => (int) $matches[3],
        ];
    }

    /**
     * Apply a major/minor/patch increment to a version string.
     *
     * @throws \InvalidArgumentException when the bump type is unknown
     */
    public static function bump(string $number, string $type): string
    {
        ['major' => $major, 'minor' => $minor, 'patch' => $patch] = static::parse($number);

        return match ($type) {
            'major' => ($major + 1).'.0.0',
            'minor' => $major.'.'.($minor + 1).'.0',
            'patch' => $major.'.'.$minor.'.'.($patch + 1),
            default => throw new \InvalidArgumentException("Invalid bump type: {$type}"),
        };
    }

    /**
     * Write a new version to the manifest and return the stored payload.
     *
     * @return array{version: string, released_at: string}
     */
    public static function write(string $number, ?string $releasedAt = null): array
    {
        static::parse($number);

        $manifest = [
            'version' => $number,
            'released_at' => $releasedAt ?? Carbon::now()->format('Y-m-d H:i:s'),
        ];

        file_put_contents(static::path(), json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);

        static::$manifest = $manifest;

        return $manifest;
    }

    /**
     * Drop the in-process caches so the next read hits the filesystem again.
     */
    public static function flush(): void
    {
        static::$manifest = null;
        static::$commitResolved = false;
        static::$commit = null;
    }

    /**
     * Decoded manifest, read once per process.
     *
     * @return array<mixed>
     */
    protected static function manifest(): array
    {
        if (static::$manifest !== null) {
            return static::$manifest;
        }

        $path = static::path();

        if (! is_file($path)) {
            return static::$manifest = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return static::$manifest = is_array($decoded) ? $decoded : [];
    }

    /**
     * Read HEAD out of the git directory, following the ref and packed-refs.
     */
    protected static function resolveCommit(): ?string
    {
        $git = base_path('.git');

        if (! is_dir($git) || ! is_file("{$git}/HEAD")) {
            return null;
        }

        $head = trim((string) file_get_contents("{$git}/HEAD"));

        /** Detached HEAD already holds the hash itself. */
        if (! str_starts_with($head, 'ref: ')) {
            return static::shorten($head);
        }

        $ref = substr($head, 5);

        if (is_file("{$git}/{$ref}")) {
            return static::shorten(trim((string) file_get_contents("{$git}/{$ref}")));
        }

        /** Freshly cloned repositories keep their refs packed in a single file. */
        if (is_file("{$git}/packed-refs")) {
            foreach (file("{$git}/packed-refs", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (str_ends_with($line, " {$ref}")) {
                    return static::shorten(strtok($line, ' '));
                }
            }
        }

        return null;
    }

    /**
     * Reduce a full hash to the 7 characters git itself abbreviates to.
     */
    protected static function shorten(string $hash): ?string
    {
        return preg_match('/^[0-9a-f]{40}$/i', $hash) ? substr($hash, 0, 7) : null;
    }
}
