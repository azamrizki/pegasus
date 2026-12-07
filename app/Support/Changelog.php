<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;

/**
 * Conventional Commits reader and CHANGELOG.md writer.
 *
 * Commits between the last release tag and HEAD decide both the next bump type
 * (breaking → major, feat → minor, anything else → patch) and the markdown
 * section prepended to the changelog.
 *
 * @phpstan-type Commit array{hash: string, type: string|null, scope: string|null, subject: string, breaking: bool}
 * @phpstan-type Entry array{scope: string|null, subject: string, hash: string|null}
 * @phpstan-type Section array{title: string, entries: list<Entry>}
 * @phpstan-type Release array{version: string, date: string|null, sections: list<Section>}
 */
class Changelog
{
    /** Commit types that earn a changelog section, in render order. */
    public const SECTIONS = [
        'feat' => 'Features',
        'fix' => 'Bug Fixes',
        'perf' => 'Performance',
        'refactor' => 'Refactors',
        'docs' => 'Documentation',
        'style' => 'Styling',
        'build' => 'Build',
    ];

    /** Field and record separators used to keep `git log` output parseable. */
    protected const FIELD = "\x1f";

    protected const RECORD = "\x1e";

    /**
     * Absolute path of the changelog file.
     */
    public static function path(): string
    {
        return base_path('CHANGELOG.md');
    }

    /**
     * Most recent version tag, or null when the repository has never released.
     */
    public static function lastTag(): ?string
    {
        $result = static::git(['git', 'describe', '--tags', '--abbrev=0', '--match', 'v*']);

        return $result === null || $result === '' ? null : $result;
    }

    /**
     * Parsed commits reachable from HEAD but not from the given tag.
     *
     * @return list<Commit>
     */
    public static function commitsSince(?string $tag): array
    {
        $range = $tag === null ? 'HEAD' : "{$tag}..HEAD";
        $format = '%H'.static::FIELD.'%s'.static::FIELD.'%b'.static::RECORD;
        $output = static::git(['git', 'log', '--no-merges', "--pretty=format:{$format}", $range]);

        if ($output === null || trim($output) === '') {
            return [];
        }

        $commits = [];

        foreach (explode(static::RECORD, $output) as $record) {
            $record = trim($record, "\n\r");

            if ($record === '') {
                continue;
            }

            [$hash, $subject, $body] = array_pad(explode(static::FIELD, $record, 3), 3, '');

            $commits[] = static::parse($hash, $subject, $body);
        }

        return $commits;
    }

    /**
     * Break a single commit down into its Conventional Commits parts.
     *
     * A subject that does not follow the convention keeps a null type, which
     * leaves it out of the rendered sections while still counting as a change.
     *
     * @return Commit
     */
    public static function parse(string $hash, string $subject, string $body): array
    {
        $pattern = '/^(?<type>[a-z]+)(?:\((?<scope>[^)]+)\))?(?<breaking>!)?:\s*(?<subject>.+)$/i';
        $matched = (bool) preg_match($pattern, trim($subject), $matches);

        return [
            'hash' => substr(trim($hash), 0, 7),
            'type' => $matched ? strtolower($matches['type']) : null,
            'scope' => $matched && $matches['scope'] !== '' ? $matches['scope'] : null,
            'subject' => $matched ? $matches['subject'] : trim($subject),
            'breaking' => ($matched && $matches['breaking'] === '!')
                || str_contains($body, 'BREAKING CHANGE'),
        ];
    }

    /**
     * Bump type implied by a set of commits.
     *
     * @param  list<Commit>  $commits
     */
    public static function bumpType(array $commits): string
    {
        $types = array_column($commits, 'type');

        return match (true) {
            in_array(true, array_column($commits, 'breaking'), true) => 'major',
            in_array('feat', $types, true) => 'minor',
            default => 'patch',
        };
    }

    /**
     * Render the markdown section for one release.
     *
     * @param  list<Commit>  $commits
     */
    public static function render(string $number, string $date, array $commits): string
    {
        $lines = ["## {$number} - {$date}", ''];
        $breaking = array_filter($commits, fn (array $commit) => $commit['breaking']);

        if ($breaking !== []) {
            $lines[] = '### Breaking Changes';
            $lines[] = '';

            foreach ($breaking as $commit) {
                $lines[] = static::entry($commit);
            }

            $lines[] = '';
        }

        foreach (static::SECTIONS as $type => $heading) {
            $entries = array_filter($commits, fn (array $commit) => $commit['type'] === $type);

            if ($entries === []) {
                continue;
            }

            $lines[] = "### {$heading}";
            $lines[] = '';

            foreach ($entries as $commit) {
                $lines[] = static::entry($commit);
            }

            $lines[] = '';
        }

        if (count($lines) === 2) {
            $lines[] = 'No notable changes.';
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * Insert a rendered section above the newest release already on file.
     */
    public static function prepend(string $section): void
    {
        $path = static::path();
        $existing = is_file($path) ? (string) file_get_contents($path) : '';

        if (trim($existing) === '') {
            file_put_contents($path, static::header()."\n".$section);

            return;
        }

        $position = strpos($existing, "\n## ");

        if ($position === false) {
            file_put_contents($path, rtrim($existing)."\n\n".$section);

            return;
        }

        $head = substr($existing, 0, $position + 1);
        $tail = substr($existing, $position + 1);

        file_put_contents($path, $head."\n".$section."\n".$tail);
    }

    /**
     * Read CHANGELOG.md back into releases the frontend can render.
     *
     * Hand-edited entries survive: anything that is not a `- **scope:** subject
     * (hash)` bullet still comes through as a plain subject.
     *
     * @param  string|null  $path  Defaults to the project CHANGELOG.md
     * @return list<Release>
     */
    public static function releases(?string $path = null): array
    {
        $path ??= static::path();

        if (! is_file($path)) {
            return [];
        }

        $releases = [];
        $release = null;
        $sections = [];
        $title = null;
        $entries = [];

        foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = rtrim($line);

            if (preg_match('/^##\s+\[?v?(?<version>[^\]\s]+)\]?(?:\s+-\s+(?<date>.+))?$/', $line, $matches)) {
                if ($title !== null) {
                    $sections[] = ['title' => $title, 'entries' => $entries];
                }

                if ($release !== null) {
                    $releases[] = [...$release, 'sections' => $sections];
                }

                $release = [
                    'version' => $matches['version'],
                    'date' => trim($matches['date'] ?? '') ?: null,
                ];
                $sections = [];
                $title = null;
                $entries = [];

                continue;
            }

            if ($release === null) {
                continue;
            }

            if (preg_match('/^###\s+(?<title>.+)$/', $line, $matches)) {
                if ($title !== null) {
                    $sections[] = ['title' => $title, 'entries' => $entries];
                }

                $title = trim($matches['title']);
                $entries = [];

                continue;
            }

            if ($title !== null && str_starts_with($line, '- ')) {
                $entries[] = static::entryFrom(substr($line, 2));
            }
        }

        if ($title !== null) {
            $sections[] = ['title' => $title, 'entries' => $entries];
        }

        if ($release !== null) {
            $releases[] = [...$release, 'sections' => $sections];
        }

        return $releases;
    }

    /**
     * Intro block written once, when the changelog does not exist yet.
     */
    public static function header(): string
    {
        return implode("\n", [
            '# Changelog',
            '',
            'All notable changes to this project are documented in this file.',
            'The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)',
            'and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).',
            '',
        ]);
    }

    /**
     * Reverse of {@see static::entry()} — one markdown bullet back into parts.
     *
     * @return Entry
     */
    protected static function entryFrom(string $bullet): array
    {
        $pattern = '/^(?:\*\*(?<scope>[^*]+):\*\*\s*)?(?<subject>.*?)(?:\s*\((?<hash>[0-9a-f]{7,40})\))?$/';
        preg_match($pattern, trim($bullet), $matches);

        return [
            'scope' => ($matches['scope'] ?? '') !== '' ? $matches['scope'] : null,
            'subject' => $matches['subject'] ?? trim($bullet),
            'hash' => ($matches['hash'] ?? '') !== '' ? $matches['hash'] : null,
        ];
    }

    /**
     * One bullet: scope in bold, subject, then the abbreviated hash.
     *
     * @param  Commit  $commit
     */
    protected static function entry(array $commit): string
    {
        $scope = $commit['scope'] === null ? '' : "**{$commit['scope']}:** ";

        return "- {$scope}{$commit['subject']} ({$commit['hash']})";
    }

    /**
     * Run a git command in the project root, returning null when it fails.
     *
     * @param  list<string>  $command
     */
    protected static function git(array $command): ?string
    {
        $result = Process::path(base_path())->run($command);

        return $result->successful() ? trim($result->output()) : null;
    }
}
