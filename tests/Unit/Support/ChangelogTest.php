<?php

use App\Support\Changelog;

/**
 * A parsed commit built without going through git.
 *
 * @return array{hash: string, type: string|null, scope: string|null, subject: string, breaking: bool}
 */
function changelogCommit(?string $type, bool $breaking = false, ?string $scope = null, string $subject = 'subject', string $hash = 'abc1234'): array
{
    return ['hash' => $hash, 'type' => $type, 'scope' => $scope, 'subject' => $subject, 'breaking' => $breaking];
}

it('parses the type, scope and subject of a conventional commit', function () {
    expect(Changelog::parse('abc1234def', 'feat(module): add tree view', ''))->toBe([
        'hash' => 'abc1234',
        'type' => 'feat',
        'scope' => 'module',
        'subject' => 'add tree view',
        'breaking' => false,
    ]);
});

it('marks a commit as breaking from the bang or the footer', function (string $subject, string $body) {
    expect(Changelog::parse('abc1234def', $subject, $body)['breaking'])->toBeTrue();
})->with([
    'bang' => ['refactor!: drop the legacy api', ''],
    'footer' => ['fix: guard null', 'BREAKING CHANGE: config moved'],
]);

it('keeps a free-form subject without a type', function () {
    $commit = Changelog::parse('abc1234def', 'wip on the sidebar', '');

    expect($commit['type'])->toBeNull()
        ->and($commit['subject'])->toBe('wip on the sidebar');
});

it('derives the bump type from the strongest commit', function (array $commits, string $expected) {
    expect(Changelog::bumpType($commits))->toBe($expected);
})->with([
    'feature' => [[changelogCommit('fix'), changelogCommit('feat'), changelogCommit('chore')], 'minor'],
    'fixes only' => [[changelogCommit('fix'), changelogCommit('docs')], 'patch'],
    'breaking' => [[changelogCommit('feat'), changelogCommit('fix', true)], 'major'],
    'no commits' => [[], 'patch'],
]);

it('renders breaking changes first, groups by type and drops skipped types', function () {
    $section = Changelog::render('1.1.0', '2026-09-03', [
        changelogCommit('feat', false, 'role', 'add tree view', 'aaaaaaa'),
        changelogCommit('fix', false, null, 'guard null user', 'bbbbbbb'),
        changelogCommit('chore', false, null, 'bump deps', 'ccccccc'),
        changelogCommit('refactor', true, 'api', 'drop v1', 'ddddddd'),
    ]);

    expect($section)->toBe(implode("\n", [
        '## 1.1.0 - 2026-09-03',
        '',
        '### Breaking Changes',
        '',
        '- **api:** drop v1 (ddddddd)',
        '',
        '### Features',
        '',
        '- **role:** add tree view (aaaaaaa)',
        '',
        '### Bug Fixes',
        '',
        '- guard null user (bbbbbbb)',
        '',
        '### Refactors',
        '',
        '- **api:** drop v1 (ddddddd)',
        '',
    ]));
});

it('renders a heading for a release without notable changes', function () {
    expect(Changelog::render('1.0.1', '2026-09-03', []))->toBe("## 1.0.1 - 2026-09-03\n\nNo notable changes.\n");
});

it('reads a rendered changelog back into releases and entries', function () {
    $file = tempnam(sys_get_temp_dir(), 'changelog');
    file_put_contents($file, implode("\n", [
        Changelog::header(),
        Changelog::render('1.1.0', '2026-09-03', [
            changelogCommit('feat', false, 'role', 'add tree view', 'aaaaaaa'),
            changelogCommit('fix', false, null, 'guard null user', 'bbbbbbb'),
        ]),
        Changelog::render('1.0.0', '2026-08-01', []),
    ]));

    $releases = Changelog::releases($file);
    unlink($file);

    expect($releases)->toBe([
        [
            'version' => '1.1.0',
            'date' => '2026-09-03',
            'sections' => [
                ['title' => 'Features', 'entries' => [['scope' => 'role', 'subject' => 'add tree view', 'hash' => 'aaaaaaa']]],
                ['title' => 'Bug Fixes', 'entries' => [['scope' => null, 'subject' => 'guard null user', 'hash' => 'bbbbbbb']]],
            ],
        ],
        ['version' => '1.0.0', 'date' => '2026-08-01', 'sections' => []],
    ]);
});
