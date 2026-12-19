<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function historyActor(array $permissions = ['operator.read', 'log-operator.read']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create(['fullname' => 'Super Admin']);
}

/**
 * Write one audit row about a record directly.
 *
 * @param  array<string, mixed>  $attributes
 */
function historyRow(Operator|Role $subject, array $attributes = []): OperatorLog
{
    return OperatorLog::query()->create($attributes + [
        'event' => 'updated',
        'subject_type' => $subject->getMorphClass(),
        'subject_id' => $subject->getKey(),
        'created_at' => now(),
    ]);
}

it('sends guests to the sign-in page', function () {
    $this->get(route('log-history.show', ['subject' => 'operator', 'id' => 1]))->assertRedirect(route('auth.login'));
});

it('forbids an operator who may not read that kind of record', function () {
    $this->actingAs(historyActor(['role.read']))
        ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => 1]))
        ->assertForbidden();
});

it('answers 404 to an alias missing from the registry', function () {
    $this->actingAs(historyActor())
        ->getJson(route('log-history.show', ['subject' => 'setting', 'id' => 1]))
        ->assertNotFound();
});

it('lists created, updated, archived and restored entries newest first with their changes', function () {
    $actor = historyActor();
    $this->actingAs($actor);

    $operator = Operator::factory()->create(['username' => 'operator', 'fullname' => 'Regular Operator', 'email' => 'op@old-mail.com', 'active' => false]);
    $operator->update(['email' => 'operator@email.com', 'active' => true]);
    $operator->delete();
    $operator->restore();

    $response = $this->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $operator->id]))->assertOk();

    expect($response->json('total'))->toBe(4)
        ->and($response->json('next_before'))->toBeNull()
        ->and(array_column($response->json('items'), 'event'))->toBe(['restored', 'archived', 'updated', 'created']);

    $updated = $response->json('items.2');
    expect($updated['actor'])->toBe(['name' => 'Super Admin', 'initials' => 'SA'])
        ->and($updated['created_at'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/')
        ->and($updated['changes'])->toContain(['field' => 'email', 'before' => 'op@old-mail.com', 'after' => 'operator@email.com'])
        ->and(array_column($updated['changes'], 'field'))->not->toContain('updated_at');

    $created = collect($response->json('items.3.changes'))->keyBy('field');
    expect($created['username'])->toBe(['field' => 'username', 'before' => null, 'after' => 'operator'])
        ->and($created->keys())->not->toContain('password', 'id', 'created_at', 'updated_at', 'remember_token');

    expect($response->json('items.1.changes'))->toBe([])
        ->and($response->json('items.0.changes'))->not->toBe([]);
});

it('labels a deletion of a record that cannot be archived as deleted, and an unknown author as null', function () {
    $actor = historyActor(['role.read']);
    $role = Role::factory()->create(['name' => 'auditors']);
    historyRow($role, ['operator_id' => null, 'event' => 'deleted', 'before' => ['name' => 'auditors']]);
    historyRow($role, ['operator_id' => $actor->id, 'event' => 'updated', 'before' => ['name' => 'old', 'requires_2fa' => false], 'after' => ['name' => 'auditors', 'requires_2fa' => false]]);

    $items = $this->actingAs($actor)
        ->getJson(route('log-history.show', ['subject' => 'role', 'id' => $role->id]))
        ->assertOk()
        ->json('items');

    expect($items[0]['changes'])->toBe([['field' => 'name', 'before' => 'old', 'after' => 'auditors']])
        ->and($items[1]['event'])->toBe('deleted')
        ->and($items[1]['actor'])->toBeNull()
        ->and($items[1]['changes'])->toBe([]);
});

it('shows where a change came from only to readers of the operator log', function (array $permissions, ?string $ip, ?string $agent) {
    $actor = historyActor($permissions);
    $subject = Operator::factory()->create();
    historyRow($subject, [
        'operator_id' => $actor->id,
        'ip' => '10.0.0.7',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        'after' => ['active' => true],
        'before' => ['active' => false],
    ]);

    $item = $this->actingAs($actor)
        ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $subject->id]))
        ->assertOk()
        ->json('items.0');

    expect($item['ip'])->toBe($ip)->and($item['agent'])->toBe($agent);
})->with([
    'with log-operator.read' => [['operator.read', 'log-operator.read'], '10.0.0.7', 'Chrome on macOS'],
    'without it' => [['operator.read'], null, null],
]);

it('pages by id with a cursor and counts the total on the first page only', function () {
    $actor = historyActor();
    $subject = Operator::factory()->create();
    $rows = collect(range(1, 23))->map(fn () => historyRow($subject, ['operator_id' => $actor->id]));
    historyRow($subject, ['operator_id' => $actor->id, 'event' => 'login']);
    historyRow(Operator::factory()->create(), ['operator_id' => $actor->id]);

    $first = $this->actingAs($actor)
        ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $subject->id]))
        ->assertOk();

    expect($first->json('items'))->toHaveCount(20)
        ->and($first->json('total'))->toBe(23)
        ->and($first->json('items.0.id'))->toBe($rows->last()->id)
        ->and($first->json('next_before'))->toBe($rows[3]->id);

    $second = $this->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $subject->id, 'before' => $first->json('next_before')]))
        ->assertOk();

    expect(array_column($second->json('items'), 'id'))->toBe([$rows[2]->id, $rows[1]->id, $rows[0]->id])
        ->and($second->json('next_before'))->toBeNull()
        ->and($second->json('total'))->toBeNull();
});

it('keeps the history of a record that was deleted for good', function () {
    $actor = historyActor();
    $subject = Operator::factory()->create();
    historyRow($subject, ['operator_id' => $actor->id, 'event' => 'created', 'after' => ['username' => 'gone']]);
    $this->actingAs($actor);
    $subject->forceDelete();

    $this->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $subject->id]))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('items.0.event', 'force_deleted')
        ->assertJsonPath('items.1.changes', [['field' => 'username', 'before' => null, 'after' => 'gone']]);
});

it('rejects a cursor that is not a positive id', function () {
    $this->actingAs(historyActor())
        ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => 1, 'before' => 'x']))
        ->assertUnprocessable();
});
