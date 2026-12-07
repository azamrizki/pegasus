<?php

use App\Support\Version;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    app()->setBasePath(base_path('tests/Fixtures/version-bump'));
    Version::flush();
});

afterEach(function () {
    Version::flush();
});

it('previews the next version and changelog section without writing anything on a dry run', function () {
    Process::preventStrayProcesses();
    Process::fake([
        '*git*describe*' => Process::result('v1.4.2'),
        '*git*log*' => Process::result(implode("\x1e", [
            "aaaaaaa1111111111111111111111111111111\x1ffeat(role): add tree view\x1f",
            "bbbbbbb2222222222222222222222222222222\x1ffix: guard null user\x1f",
        ])."\x1e"),
    ]);
    $manifest = (string) file_get_contents(base_path('version.json'));

    $this->artisan('version:bump --dry-run')
        ->expectsTable(['Current', 'Type', 'Next', 'Since', 'Commits'], [['1.4.2', 'minor', '1.5.0', 'v1.4.2', 2]])
        ->expectsOutputToContain('- **role:** add tree view (aaaaaaa)')
        ->expectsOutputToContain('- guard null user (bbbbbbb)')
        ->expectsOutputToContain('Dry run — nothing was written.')
        ->assertSuccessful();

    expect((string) file_get_contents(base_path('version.json')))->toBe($manifest)
        ->and(base_path('CHANGELOG.md'))->not->toBeFile();
    Process::assertNotRan(fn (PendingProcess $process): bool => is_array($process->command) && in_array($process->command[1] ?? null, ['add', 'commit', 'tag'], true));
});

it('rejects an unknown bump type', function () {
    Process::fake([
        '*git*describe*' => Process::result('v1.4.2'),
        '*git*log*' => Process::result(''),
    ]);

    $this->artisan('version:bump huge --dry-run')
        ->expectsOutputToContain('Invalid bump type: huge. Use major, minor or patch.')
        ->assertFailed();
});
