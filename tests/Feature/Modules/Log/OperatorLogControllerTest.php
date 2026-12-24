<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function operatorLogActor(array $permissions = ['log-operator.read']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * Write one audit row directly.
 *
 * @param  array<string, mixed>  $attributes
 */
function operatorLogRow(array $attributes): OperatorLog
{
    return OperatorLog::query()->create($attributes + ['event' => 'updated', 'created_at' => now()]);
}

/**
 * Rows of a streamed operator log CSV export, header row first, BOM stripped.
 *
 * @return list<list<string|null>>
 */
function operatorLogCsvRows(TestResponse $response): array
{
    $lines = preg_split('/\r?\n/', trim(substr($response->streamedContent(), 3))) ?: [];

    return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);
}

describe('index', function () {
    it('renders the operator log with the events and operators of its filters', function () {
        $actor = operatorLogActor();
        $author = Operator::factory()->create(['username' => 'auditee', 'fullname' => 'Audit Tee']);
        operatorLogRow(['operator_id' => $author->id, 'event' => 'login']);
        operatorLogRow(['operator_id' => $author->id, 'event' => 'deleted']);
        operatorLogRow(['operator_id' => null, 'event' => 'deleted']);

        $this->actingAs($actor)
            ->get(route('log-operator.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Log::Operator')
                ->has('pageHeader')
                ->where('events', ['deleted', 'login'])
                ->where('operators', [['id' => $author->id, 'label' => 'Audit Tee (auditee)']]));
    });

    it('forbids an operator without log-operator.read', function () {
        $this->actingAs(operatorLogActor(['log-viewer.read']))->get(route('log-operator.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('log-operator.index'))->assertRedirect(route('auth.login'));
    });
});

describe('table', function () {
    it('returns rows newest first with operator, subject, before/after diff and context', function () {
        $actor = operatorLogActor();
        $role = Role::factory()->create(['name' => 'auditors']);
        operatorLogRow(['operator_id' => $actor->id, 'event' => 'login', 'created_at' => now()->subHour()]);
        operatorLogRow([
            'operator_id' => $actor->id,
            'ip' => '10.0.0.7',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            'event' => 'updated',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
            'before' => ['name' => 'old', 'requires_2fa' => false, 'permissions' => ['a.read']],
            'after' => ['name' => 'auditors', 'requires_2fa' => false, 'permissions' => ['a.read', 'b.read'], 'guard' => null],
            'context' => ['access' => true],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($actor)->getJson(route('log-operator.table'))->assertOk()->assertJsonPath('success', true);
        $rows = $response->json('data.data');

        expect(array_column($rows, 'event'))->toBe(['updated', 'login'])
            ->and($rows[0])->toMatchArray([
                'ip' => '10.0.0.7',
                'browser' => 'Chrome',
                'os' => 'Windows',
                'operator' => ['id' => $actor->id, 'username' => $actor->username, 'fullname' => $actor->fullname],
                'subject' => ['type' => $role->getMorphClass(), 'name' => 'Role', 'id' => $role->id],
                'context' => "{\n    \"access\": true\n}",
            ])
            ->and($rows[0]['changes'])->toBe([
                ['field' => 'name', 'before' => 'old', 'after' => 'auditors', 'changed' => true],
                ['field' => 'requires_2fa', 'before' => 'false', 'after' => 'false', 'changed' => false],
                ['field' => 'permissions', 'before' => '["a.read"]', 'after' => '["a.read","b.read"]', 'changed' => true],
                ['field' => 'guard', 'before' => null, 'after' => 'null', 'changed' => true],
            ])
            ->and($rows[1])->toMatchArray(['subject' => null, 'changes' => [], 'context' => null])
            ->and($rows[0]['created_at'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/');
    });

    it('keeps the author of rows written by an archived operator', function () {
        $actor = operatorLogActor();
        $archived = Operator::factory()->create(['username' => 'gone']);
        operatorLogRow(['operator_id' => $archived->id]);
        $archived->delete();

        $rows = $this->actingAs($actor)->getJson(route('log-operator.table', ['event' => 'updated']))->json('data.data');

        expect(array_column(array_column($rows, 'operator'), 'username'))->toContain('gone');
    });

    it('filters by event, operator, date range and search', function () {
        $actor = operatorLogActor();
        $alice = Operator::factory()->create(['username' => 'alice']);
        $bob = Operator::factory()->create(['username' => 'bob']);
        operatorLogRow(['operator_id' => $alice->id, 'event' => 'login', 'ip' => '10.0.0.1', 'created_at' => '2026-11-01 08:00:00']);
        operatorLogRow(['operator_id' => $alice->id, 'event' => 'updated', 'ip' => '10.0.0.2', 'created_at' => '2026-11-02 23:59:00']);
        operatorLogRow(['operator_id' => $bob->id, 'event' => 'login', 'ip' => '192.168.1.9', 'created_at' => '2026-11-03 00:00:00']);

        $ips = fn (array $query): array => array_column($this->actingAs($actor)->getJson(route('log-operator.table', $query))->json('data.data'), 'ip');

        expect($ips(['event' => 'login']))->toBe(['192.168.1.9', '10.0.0.1'])
            ->and($ips(['operator_id' => $alice->id]))->toBe(['10.0.0.2', '10.0.0.1'])
            ->and($ips(['date_from' => '2026-11-02', 'date_to' => '2026-11-02']))->toBe(['10.0.0.2'])
            ->and($ips(['search' => 'bob']))->toBe(['192.168.1.9'])
            ->and($ips(['search' => '10.0.0', 'sortColumn' => 'ip', 'sortDir' => 'asc']))->toBe(['10.0.0.1', '10.0.0.2']);
    });

    it('picks whole days of the display timezone on the stored times', function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        $actor = operatorLogActor();
        app(PreferenceService::class)->set($actor, 'timezone', 'UTC');
        app(DisplayTimezoneService::class)->forget();
        /** Stored in Asia/Jakarta (UTC+7): 2026-11-02 in UTC runs from 07:00 that day to 07:00 the next. */
        operatorLogRow(['ip' => '10.0.0.1', 'created_at' => '2026-11-02 06:59:59']);
        operatorLogRow(['ip' => '10.0.0.2', 'created_at' => '2026-11-02 07:00:00']);
        operatorLogRow(['ip' => '10.0.0.3', 'created_at' => '2026-11-03 06:59:59']);
        operatorLogRow(['ip' => '10.0.0.4', 'created_at' => '2026-11-03 07:00:00']);

        $rows = $this->actingAs($actor)
            ->getJson(route('log-operator.table', ['date_from' => '2026-11-02', 'date_to' => '2026-11-02']))
            ->json('data.data');

        expect(array_column($rows, 'ip'))->toBe(['10.0.0.3', '10.0.0.2'])
            ->and(array_column($rows, 'created_at'))->toBe(['2026-11-02 23:59:59', '2026-11-02 00:00:00']);
    });

    it('rejects a date range that ends before it starts', function () {
        $this->actingAs(operatorLogActor())
            ->getJson(route('log-operator.table', ['date_from' => '2026-11-05', 'date_to' => '2026-11-01']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    });

    it('forbids the rows without log-operator.read', function () {
        $this->actingAs(operatorLogActor(['log-viewer.read']))->getJson(route('log-operator.table'))->assertForbidden();
    });

    it('reports the unfiltered row count only while a search or filter is active', function () {
        $actor = operatorLogActor();
        operatorLogRow(['event' => 'login', 'ip' => '10.0.0.1']);
        operatorLogRow(['event' => 'updated', 'ip' => '10.0.0.2']);
        $rows = OperatorLog::query()->count();

        $this->actingAs($actor)->getJson(route('log-operator.table'))->assertJsonPath('summary.unfiltered', null);
        $this->actingAs($actor)->getJson(route('log-operator.table', ['event' => 'login']))
            ->assertJsonPath('data.total', OperatorLog::query()->where('event', 'login')->count())
            ->assertJsonPath('summary.unfiltered', $rows);
    });
});

describe('export', function () {
    it('downloads the matching rows as CSV with the table columns', function () {
        $actor = operatorLogActor();
        $role = Role::factory()->create();
        operatorLogRow(['operator_id' => $actor->id, 'event' => 'deleted', 'ip' => '10.9.9.9', 'subject_type' => $role->getMorphClass(), 'subject_id' => $role->id, 'created_at' => '2026-11-01 08:09:10']);
        operatorLogRow(['operator_id' => $actor->id, 'event' => 'login', 'ip' => '10.0.0.1']);

        $rows = operatorLogCsvRows($this->actingAs($actor)->get(route('log-operator.export', ['event' => 'deleted'])));

        expect($rows[0])->toBe(['When', 'Operator', 'IP', 'Event', 'Subject'])
            ->and($rows)->toHaveCount(2)
            ->and($rows[1])->toBe(['2026-11-01 08:09:10', $actor->fullname ?: $actor->username, '10.9.9.9', 'deleted', "Role #{$role->id}"]);
    });

    it('forbids the export without log-operator.read', function () {
        $this->actingAs(operatorLogActor(['log-viewer.read']))->get(route('log-operator.export'))->assertForbidden();
    });
});
