<?php

use App\Models\Operator;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Log\Services\LogViewerService;

/**
 * Every test reads logs from a storage folder of its own, removed afterwards, so the real
 * storage/logs is never read or written.
 */
beforeEach(function () {
    $this->originalStorage = storage_path();
    $this->logStorage = storage_path('framework/testing/log-viewer-'.uniqid());
    File::ensureDirectoryExists($this->logStorage.'/logs');
    $this->app->useStoragePath($this->logStorage);
});

afterEach(function () {
    $this->app->useStoragePath($this->originalStorage);
    File::deleteDirectory($this->logStorage);
});

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function logViewerActor(array $permissions = ['log-viewer.read']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * Write a file in the test's log folder.
 */
function logViewerFile(string $name, string $content, ?int $modified = null): string
{
    $path = storage_path('logs/'.$name);
    File::put($path, $content);

    if ($modified !== null) {
        touch($path, $modified);
    }

    return $path;
}

/**
 * One Laravel log entry, optionally followed by a stack trace.
 */
function logViewerEntry(string $datetime, string $level, string $message, string $trace = ''): string
{
    return "[{$datetime}] testing.{$level}: {$message}\n".($trace === '' ? '' : $trace."\n");
}

describe('index', function () {
    it('lists the log files, most recently modified first, and nothing else', function () {
        logViewerFile('laravel-2026-12-05.log', "old\n", 1_700_000_000);
        logViewerFile('laravel-2026-12-06.log', "new\n", 1_800_000_000);
        logViewerFile('secret.txt', "no\n");
        File::ensureDirectoryExists(storage_path('logs/nested'));
        logViewerFile('nested/inner.log', "no\n");

        $this->actingAs(logViewerActor())
            ->get(route('log-viewer.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Log::Viewer')
                ->has('pageHeader')
                ->where('levels', LogViewerService::LEVELS)
                ->has('files', 2)
                ->where('files.0.name', 'laravel-2026-12-06.log')
                ->where('files.0.size', 4)
                ->where('files.0.size_label', '4 B')
                ->where('files.0.modified_at', date('Y-m-d H:i:s', 1_800_000_000))
                ->where('files.1.name', 'laravel-2026-12-05.log'));
    });

    it('forbids an operator without log-viewer.read', function () {
        $this->actingAs(logViewerActor(['log-operator.read']))->get(route('log-viewer.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('log-viewer.index'))->assertRedirect(route('auth.login'));
    });
});

describe('content', function () {
    it('parses the entries newest first, with the stack trace as details', function () {
        logViewerFile('laravel.log', implode('', [
            logViewerEntry('2026-12-07 10:00:00', 'INFO', 'Booted'),
            logViewerEntry('2026-12-07 10:00:05', 'ERROR', 'Boom {"exception":"[object] (RuntimeException(code: 0): Boom)', "[stacktrace]\n#0 /app/Foo.php(12): bar()\n#1 {main}\n\"}"),
        ]));

        $response = $this->actingAs(logViewerActor())->getJson(route('log-viewer.content', ['file' => 'laravel.log']))->assertOk();

        expect($response->json('entries'))->toBe([
            [
                'id' => strlen(logViewerEntry('2026-12-07 10:00:00', 'INFO', 'Booted')),
                'datetime' => '2026-12-07 10:00:05',
                'env' => 'testing',
                'level' => 'error',
                'message' => 'Boom {"exception":"[object] (RuntimeException(code: 0): Boom)',
                'details' => "[stacktrace]\n#0 /app/Foo.php(12): bar()\n#1 {main}\n\"}",
            ],
            ['id' => 0, 'datetime' => '2026-12-07 10:00:00', 'env' => 'testing', 'level' => 'info', 'message' => 'Booted', 'details' => null],
        ])
            ->and($response->json('offset'))->toBe(0)
            ->and($response->json('hasMore'))->toBeFalse()
            ->and($response->json('file.name'))->toBe('laravel.log');
    });

    it('filters by level and by search text, details included', function () {
        logViewerFile('laravel.log', implode('', [
            logViewerEntry('2026-12-07 10:00:00', 'INFO', 'User signed in'),
            logViewerEntry('2026-12-07 10:00:01', 'ERROR', 'Query failed', '#0 /app/Repository.php(9): find()'),
            logViewerEntry('2026-12-07 10:00:02', 'WARNING', 'Slow query'),
        ]));
        $actor = logViewerActor();

        $messages = fn (array $query): array => array_column(
            $this->actingAs($actor)->getJson(route('log-viewer.content', ['file' => 'laravel.log'] + $query))->json('entries'),
            'message',
        );

        expect($messages(['level' => 'error']))->toBe(['Query failed'])
            ->and($messages(['search' => 'QUERY']))->toBe(['Slow query', 'Query failed'])
            ->and($messages(['search' => 'repository.php']))->toBe(['Query failed'])
            ->and($messages(['level' => 'warning', 'search' => 'signed']))->toBe([]);
    });

    it('pages backwards through a large file without losing or repeating an entry', function () {
        $entries = [];
        for ($i = 1; $i <= 2_000; $i++) {
            $trace = $i % 50 === 0 ? "[stacktrace]\n#0 /app/Job{$i}.php(1): run()\n#1 {main}" : '';
            $entries[] = logViewerEntry('2026-12-07 10:00:00', $i % 50 === 0 ? 'ERROR' : 'INFO', "Entry {$i} ".str_repeat('x', 300), $trace);
        }
        logViewerFile('big.log', implode('', $entries));
        $actor = logViewerActor();

        $seen = [];
        $before = null;
        $pages = 0;
        do {
            $page = $this->actingAs($actor)->getJson(route('log-viewer.content', ['file' => 'big.log', 'before' => $before]))->assertOk();
            $seen = [...$seen, ...array_map(fn (string $message): int => (int) explode(' ', $message)[1], array_column($page->json('entries'), 'message'))];
            $before = $page->json('offset');
            $pages++;
        } while ($page->json('hasMore') && $pages < 50);

        $errors = $this->actingAs($actor)->getJson(route('log-viewer.content', ['file' => 'big.log', 'level' => 'error']))->json('entries');

        expect($pages)->toBe(20)
            ->and($seen)->toBe(range(2_000, 1))
            ->and($errors)->toHaveCount(40)
            ->and(collect($errors)->every(fn (array $entry): bool => str_contains((string) $entry['details'], '#1 {main}')))->toBeTrue();
    });

    it('keeps lines that precede the first entry header as an entry of their own', function () {
        logViewerFile('laravel.log', "stray line\n".logViewerEntry('2026-12-07 10:00:00', 'DEBUG', 'After'));

        $entries = $this->actingAs(logViewerActor())->getJson(route('log-viewer.content', ['file' => 'laravel.log']))->json('entries');

        expect($entries)->toHaveCount(2)
            ->and($entries[1])->toMatchArray(['level' => null, 'datetime' => null, 'message' => 'stray line']);
    });

    it('answers 404 for anything but a listed log file', function (string $file) {
        File::put($this->logStorage.'/.env', 'APP_KEY=secret');
        File::put($this->logStorage.'/outside.log', 'outside');
        logViewerFile('secret.txt', 'secret');
        File::ensureDirectoryExists(storage_path('logs/nested'));
        logViewerFile('nested/inner.log', 'inner');
        symlink($this->logStorage.'/outside.log', storage_path('logs/linked.log'));

        $this->actingAs(logViewerActor())
            ->getJson(route('log-viewer.content', ['file' => $file]))
            ->assertNotFound()
            ->assertDontSee('secret')
            ->assertDontSee('outside');
    })->with([
        'parent directory' => '../.env',
        'parent log' => '../outside.log',
        'absolute path' => '/etc/passwd',
        'dotted segments' => 'laravel.log/../../.env',
        'not a log' => 'secret.txt',
        'nested folder' => 'nested/inner.log',
        'symlink out of the folder' => 'linked.log',
        'missing file' => 'missing.log',
    ]);

    it('rejects a request without a file or with an unknown level', function () {
        $this->actingAs(logViewerActor())
            ->getJson(route('log-viewer.content', ['level' => 'loud']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file', 'level']);
    });

    it('forbids the content without log-viewer.read', function () {
        logViewerFile('laravel.log', logViewerEntry('2026-12-07 10:00:00', 'INFO', 'hidden'));

        $this->actingAs(logViewerActor(['log-operator.read']))
            ->getJson(route('log-viewer.content', ['file' => 'laravel.log']))
            ->assertForbidden();
    });
});
