<?php

use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Role;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function restoreActor(array $permissions = ['operator.read', 'operator.update']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create(['fullname' => 'Restore Admin']);
}

/**
 * The newest audit row about a record.
 */
function latestHistoryRow(Operator|Role|ModuleGroup $subject): OperatorLog
{
    return OperatorLog::query()
        ->where('subject_type', $subject->getMorphClass())
        ->where('subject_id', $subject->getKey())
        ->latest('id')
        ->firstOrFail();
}

/**
 * The restore route of a record.
 */
function restoreUrl(string $subject, int $id): string
{
    return route('log-history.restore', ['subject' => $subject, 'id' => $id]);
}

describe('restore', function () {
    it('sends guests to the sign-in page', function () {
        $this->post(restoreUrl('operator', 1), ['entry' => 1, 'fields' => ['email']])->assertRedirect(route('auth.login'));
    });

    it('sets the chosen fields back and writes an updated row tagged with the entry', function () {
        $actor = restoreActor();
        $this->actingAs($actor);
        $operator = Operator::factory()->create(['email' => 'op@old-mail.com', 'fullname' => 'Operator', 'active' => false]);
        $operator->update(['email' => 'operator@email.com', 'fullname' => 'Regular Operator', 'active' => true]);
        $entry = latestHistoryRow($operator);

        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => $entry->id, 'fields' => ['email', 'active']])
            ->assertNoContent();

        $operator->refresh();
        $row = latestHistoryRow($operator);

        expect($operator->email)->toBe('op@old-mail.com')
            ->and($operator->active)->toBeFalse()
            ->and($operator->fullname)->toBe('Regular Operator')
            ->and($row->id)->not->toBe($entry->id)
            ->and($row->event)->toBe('updated')
            ->and($row->operator_id)->toBe($actor->id)
            ->and($row->after?->getArrayCopy())->toMatchArray(['email' => 'op@old-mail.com', 'active' => false])
            ->and($row->context['restored_from'] ?? null)->toBe($entry->id)
            ->and($row->context['restored_from_at'] ?? null)->toBeString();
    });

    it('forbids an operator without the update permission', function () {
        $this->actingAs(restoreActor());
        $operator = Operator::factory()->create(['email' => 'a@example.com']);
        $operator->update(['email' => 'b@example.com']);

        $this->actingAs(restoreActor(['operator.read']))
            ->postJson(restoreUrl('operator', $operator->id), ['entry' => latestHistoryRow($operator)->id, 'fields' => ['email']])
            ->assertForbidden();

        expect($operator->refresh()->email)->toBe('b@example.com');
    });

    it('answers 404 to an entry of another record and to an entry that is not an update', function () {
        $actor = restoreActor();
        $this->actingAs($actor);
        $operator = Operator::factory()->create(['email' => 'a@example.com']);
        $other = Operator::factory()->create(['email' => 'c@example.com']);
        $other->update(['email' => 'd@example.com']);
        $created = latestHistoryRow($operator);

        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => latestHistoryRow($other)->id, 'fields' => ['email']])
            ->assertNotFound();
        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => $created->id, 'fields' => ['email']])
            ->assertNotFound();
    });

    it('answers 404 to a record type without a restorer', function () {
        config(['history.subjects.plain' => ['model' => Operator::class, 'permission' => 'operator.read']]);
        $this->actingAs(Operator::factory()->superadmin()->create());

        $this->postJson(restoreUrl('plain', 1), ['entry' => 1, 'fields' => ['email']])->assertNotFound();
    });

    it('refuses a field the restorer does not cover or the entry did not change', function (string $field) {
        $actor = restoreActor();
        $this->actingAs($actor);
        $operator = Operator::factory()->create(['email' => 'a@example.com', 'username' => 'before']);
        $operator->update(['email' => 'b@example.com', 'username' => 'after']);

        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => latestHistoryRow($operator)->id, 'fields' => ['email', $field]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fields');

        expect($operator->refresh()->email)->toBe('b@example.com');
    })->with([
        'not restorable' => ['username'],
        'not in the entry' => ['phone'],
    ]);

    it('validates the request', function () {
        $this->actingAs(restoreActor())
            ->postJson(restoreUrl('operator', 1), ['entry' => 'x', 'fields' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entry', 'fields']);
    });

    it('keeps a restored email unique', function () {
        $this->actingAs(restoreActor());
        $operator = Operator::factory()->create(['email' => 'taken@example.com']);
        $operator->update(['email' => 'new@example.com']);
        Operator::factory()->create(['email' => 'taken@example.com']);

        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => latestHistoryRow($operator)->id, 'fields' => ['email']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        expect($operator->refresh()->email)->toBe('new@example.com');
    });

    it('never lets an operator deactivate itself through a restore', function () {
        $actor = restoreActor();
        $this->actingAs($actor);
        $actor->update(['active' => false]);
        $actor->update(['active' => true]);
        $entry = OperatorLog::query()
            ->where('subject_type', $actor->getMorphClass())
            ->where('subject_id', $actor->id)
            ->where('event', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->postJson(restoreUrl('operator', $actor->id), ['entry' => $entry->id, 'fields' => ['active']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('active');
    });

    it('keeps a non-superadmin from restoring a superadmin', function () {
        $target = Operator::factory()->superadmin()->create(['email' => 'root@example.com']);
        $entry = OperatorLog::query()->create([
            'event' => 'updated',
            'subject_type' => $target->getMorphClass(),
            'subject_id' => $target->id,
            'before' => ['email' => 'old-root@example.com'],
            'after' => ['email' => 'root@example.com'],
            'created_at' => now(),
        ]);

        $this->actingAs(restoreActor())
            ->postJson(restoreUrl('operator', $target->id), ['entry' => $entry->id, 'fields' => ['email']])
            ->assertForbidden();

        expect($target->refresh()->email)->toBe('root@example.com');
    });

    it('restores a role name through the role form rules and protections', function () {
        $actor = restoreActor(['role.read', 'role.update']);
        $role = Role::factory()->create(['name' => 'auditors']);
        $this->actingAs($actor)->put(route('role.update', $role), ['name' => 'reviewers', 'permissions' => []])->assertRedirect();
        $entry = latestHistoryRow($role);

        $this->postJson(restoreUrl('role', $role->id), ['entry' => $entry->id, 'fields' => ['name']])->assertNoContent();

        expect($role->refresh()->name)->toBe('auditors')
            ->and(latestHistoryRow($role)->context['restored_from'] ?? null)->toBe($entry->id);

        Role::factory()->create(['name' => 'reviewers']);

        $this->postJson(restoreUrl('role', $role->id), ['entry' => latestHistoryRow($role)->id, 'fields' => ['name']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    });

    it('never touches the superadmin role', function () {
        $role = Role::findOrCreate('superadmin');
        $entry = OperatorLog::query()->create([
            'event' => 'updated',
            'subject_type' => $role->getMorphClass(),
            'subject_id' => $role->id,
            'before' => ['name' => 'root'],
            'after' => ['name' => 'superadmin'],
            'created_at' => now(),
        ]);

        $this->actingAs(Operator::factory()->superadmin()->create())
            ->postJson(restoreUrl('role', $role->id), ['entry' => $entry->id, 'fields' => ['name']])
            ->assertForbidden();

        expect($role->refresh()->name)->toBe('superadmin');
    });

    it('restores a menu group label', function () {
        $this->actingAs(restoreActor(['module-group.read', 'module-group.update']));
        $group = ModuleGroup::query()->create(['alias' => 'reports', 'label' => 'Reports', 'active' => true, 'order' => 90]);
        $group->update(['alias' => 'insights', 'label' => 'Insights']);

        $this->postJson(restoreUrl('module-group', $group->id), ['entry' => latestHistoryRow($group)->id, 'fields' => ['label']])
            ->assertNoContent();

        expect($group->refresh()->only(['label', 'alias']))->toBe(['label' => 'Reports', 'alias' => 'reports']);
    });
});

describe('show', function () {
    it('flags what the viewer may restore and sends the present values', function () {
        $this->actingAs(restoreActor());
        $operator = Operator::factory()->create(['email' => 'a@example.com', 'username' => 'before']);
        $operator->update(['email' => 'b@example.com', 'username' => 'after']);

        $response = $this->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $operator->id]))->assertOk();
        $changes = collect($response->json('items.0.changes'))->keyBy('field');

        expect($response->json('can_restore'))->toBeTrue()
            ->and($response->json('current'))->toMatchArray(['email' => 'b@example.com', 'active' => true])
            ->and(array_keys($response->json('current')))->not->toContain('password', 'username')
            ->and($response->json('items.0.restorable'))->toBeTrue()
            ->and($response->json('items.0.restored_from'))->toBeNull()
            ->and($changes['email']['restorable'])->toBeTrue()
            ->and($changes['username']['restorable'])->toBeFalse()
            ->and($response->json('items.1.event'))->toBe('created')
            ->and($response->json('items.1.restorable'))->toBeFalse();
    });

    it('sends no restore flags to a reader without the update permission', function () {
        $this->actingAs(restoreActor());
        $operator = Operator::factory()->create(['email' => 'a@example.com']);
        $operator->update(['email' => 'b@example.com']);

        $response = $this->actingAs(restoreActor(['operator.read']))
            ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $operator->id]))
            ->assertOk();

        expect($response->json('can_restore'))->toBeFalse()
            ->and($response->json('current'))->toBeNull()
            ->and($response->json('items.0.restorable'))->toBeFalse()
            ->and($response->json('items.0.changes.0.restorable'))->toBeFalse();
    });

    it('sends no restore flags for an operator outside the viewer\'s scope', function () {
        $target = Operator::factory()->superadmin()->create();

        $response = $this->actingAs(restoreActor())
            ->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $target->id]))
            ->assertOk();

        expect($response->json('can_restore'))->toBeFalse()
            ->and($response->json('current'))->toBeNull();
    });

    it('names the entry a restore came from', function () {
        $this->actingAs(restoreActor());
        $operator = Operator::factory()->create(['email' => 'a@example.com']);
        $operator->update(['email' => 'b@example.com']);
        $entry = latestHistoryRow($operator);
        $this->postJson(restoreUrl('operator', $operator->id), ['entry' => $entry->id, 'fields' => ['email']])->assertNoContent();

        $response = $this->getJson(route('log-history.show', ['subject' => 'operator', 'id' => $operator->id]))->assertOk();

        expect($response->json('items.0.restored_from.id'))->toBe($entry->id)
            ->and($response->json('items.0.restored_from.created_at'))->toBe($response->json('items.1.created_at'));
    });
});
