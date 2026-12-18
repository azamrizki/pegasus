<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding every operator.* permission through a `manager` role.
 *
 * @param  list<string>  $extra  More permissions for the same role.
 */
function operatorManager(array $extra = []): Operator
{
    $role = Role::factory()
        ->withPermissions(['operator.read', 'operator.create', 'operator.update', 'operator.delete', ...$extra])
        ->create(['name' => 'manager']);

    return Operator::factory()->withRole($role->name)->create();
}

/**
 * Fetch the table JSON as the given actor.
 *
 * @param  array<string, mixed>  $query
 */
function operatorTable(Operator $actor, array $query = []): TestResponse
{
    return test()->actingAs($actor)->getJson(route('operator.table', $query));
}

/**
 * Usernames on the table page, in order.
 *
 * @return list<string>
 */
function operatorTableUsernames(TestResponse $response): array
{
    return array_column($response->json('data.data'), 'username');
}

/**
 * A valid create form, with overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function operatorStorePayload(array $overrides = []): array
{
    return [
        'username' => 'new-operator',
        'password' => 'secret123',
        'role' => 'manager',
        'fullname' => 'New Operator',
        'email' => 'new@example.com',
        'phone' => '0800',
        'active' => '1',
        ...$overrides,
    ];
}

/**
 * A valid edit form for the operator, with overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function operatorUpdatePayload(Operator $operator, array $overrides = []): array
{
    return [
        'role' => 'manager',
        'fullname' => $operator->fullname,
        'email' => $operator->email,
        'phone' => $operator->phone,
        'active' => '1',
        ...$overrides,
    ];
}

it('sends guests to the login page', function () {
    $this->get(route('operator.index'))->assertRedirect(route('auth.login'));
});

it('returns 403 without the permission the route needs', function (string $method, Closure $url) {
    $actor = Operator::factory()->withPermissions(['dashboard.read'])->create();
    $target = Operator::factory()->create();

    $this->actingAs($actor)->json($method, $url($target))->assertForbidden();
})->with([
    'index' => ['get', fn () => route('operator.index')],
    'table' => ['get', fn () => route('operator.table')],
    'export' => ['get', fn () => route('operator.export')],
    'create' => ['get', fn () => route('operator.create')],
    'store' => ['post', fn () => route('operator.store')],
    'edit' => ['get', fn (Operator $target) => route('operator.edit', $target)],
    'update' => ['put', fn (Operator $target) => route('operator.update', $target)],
    'destroy' => ['delete', fn (Operator $target) => route('operator.destroy', $target->id)],
    'restore' => ['patch', fn (Operator $target) => route('operator.restore', $target->id)],
    'bulk' => ['patch', fn () => route('operator.bulk')],
]);

describe('index', function () {
    it('renders the table page with its page header', function () {
        $this->actingAs(operatorManager())
            ->get(route('operator.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Operator::Index')->has('pageHeader'));
    });
});

describe('table', function () {
    it('returns a page of operators with their roles and without credentials', function () {
        $actor = operatorManager();

        $response = operatorTable($actor)->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.total', 1);

        expect($response->json('data.data.0'))
            ->toHaveKey('roles.0.name', 'manager')
            ->not->toHaveKeys(['password', 'remember_token', 'totp_secret']);
    });

    it('searches, filters by status and sorts by a whitelisted column', function () {
        $actor = operatorManager();
        $actor->update(['username' => 'zed']);
        Operator::factory()->create(['username' => 'alice', 'fullname' => 'Alice Smith']);
        Operator::factory()->inactive()->create(['username' => 'bob', 'fullname' => 'Bob Smith']);

        expect(operatorTableUsernames(operatorTable($actor, ['search' => 'smith', 'sortColumn' => 'username', 'sortDir' => 'asc'])))->toBe(['alice', 'bob'])
            ->and(operatorTableUsernames(operatorTable($actor, ['active' => '0'])))->toBe(['bob'])
            ->and(operatorTableUsernames(operatorTable($actor, ['active' => '1', 'sortColumn' => 'username', 'sortDir' => 'desc'])))->toBe(['zed', 'alice']);
    });

    it('reads true and false in the address bar as well as 1 and 0', function () {
        $actor = operatorManager();
        $actor->update(['username' => 'zed']);
        Operator::factory()->inactive()->create(['username' => 'bob']);
        Operator::factory()->create(['username' => 'archived'])->delete();

        expect(operatorTableUsernames(operatorTable($actor, ['active' => 'false'])))->toBe(['bob'])
            ->and(operatorTableUsernames(operatorTable($actor, ['active' => 'true'])))->toBe(['zed'])
            ->and(operatorTableUsernames(operatorTable($actor, ['archive' => 'true'])))->toBe(['archived'])
            ->and(operatorTableUsernames(operatorTable($actor, ['archive' => 'false'])))->not->toContain('archived');

        operatorTable($actor, ['active' => 'yes'])->assertUnprocessable();
    });

    it('falls back to the newest first for a column outside the whitelist', function () {
        $actor = operatorManager();
        $actor->update(['login_attempt' => 5]);
        $this->travel(1)->minute();
        Operator::factory()->create(['username' => 'newest', 'login_attempt' => 0]);

        expect(operatorTableUsernames(operatorTable($actor, ['sortColumn' => 'login_attempt']))[0])->toBe('newest');
    });

    it('shows only archived operators when the archive switch is on', function () {
        $actor = operatorManager();
        Operator::factory()->create(['username' => 'archived'])->delete();

        expect(operatorTableUsernames(operatorTable($actor, ['archive' => '1'])))->toBe(['archived'])
            ->and(operatorTableUsernames(operatorTable($actor)))->not->toContain('archived');
    });

    it('pages the rows by perPage', function () {
        $actor = operatorManager();
        Operator::factory()->count(3)->create();

        operatorTable($actor, ['perPage' => 2, 'page' => 2])
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonCount(2, 'data.data');
    });

    it('reports the unfiltered row count, archive switch kept, only while a search or filter is active', function () {
        $actor = operatorManager();
        Operator::factory()->create(['username' => 'alice']);
        Operator::factory()->inactive()->create(['username' => 'bob']);
        Operator::factory()->create(['username' => 'archived'])->delete();

        operatorTable($actor, ['sortColumn' => 'username'])->assertJsonPath('summary.unfiltered', null);
        operatorTable($actor, ['search' => 'alice'])->assertJsonPath('data.total', 1)->assertJsonPath('summary.unfiltered', 3);
        operatorTable($actor, ['active' => '0'])->assertJsonPath('data.total', 1)->assertJsonPath('summary.unfiltered', 3);
        operatorTable($actor, ['archive' => '1', 'search' => 'nobody'])->assertJsonPath('data.total', 0)->assertJsonPath('summary.unfiltered', 1);
    });

    it('sends the empty column totals as a JSON object', function () {
        expect(operatorTable(operatorManager())->getContent())->toContain('"summary":{"unfiltered":null,"totals":{}}');
    });
});

describe('export', function () {
    it('streams the matching rows as CSV with role and status text', function () {
        $actor = operatorManager();
        Operator::factory()->blocked()->create(['username' => 'blocked-one', 'fullname' => 'Blocked One']);

        $response = $this->actingAs($actor)->get(route('operator.export', ['search' => 'blocked-one']))->assertOk();
        $csv = $response->streamedContent();

        expect($csv)->toContain('Username')
            ->toContain('blocked-one')
            ->toContain('Blocked')
            ->not->toContain($actor->username)
            ->not->toContain('$2y$');
    });

    it('returns 422 for an unknown format', function () {
        $this->actingAs(operatorManager())->get(route('operator.export', ['format' => 'pdf']))->assertUnprocessable();
    });
});

describe('create', function () {
    it('offers only the roles and permissions the actor may hand out', function () {
        $actor = operatorManager();
        Role::factory()->withPermissions(['role.delete'])->create(['name' => 'role-admin']);
        Role::findOrCreate('superadmin');

        $this->actingAs($actor)
            ->get(route('operator.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Operator::Create')
                ->where('roles', [['id' => Role::findByName('manager')->id, 'name' => 'manager']])
                ->where('permissions', [
                    ['value' => 'operator.create'],
                    ['value' => 'operator.delete'],
                    ['value' => 'operator.read'],
                    ['value' => 'operator.update'],
                ])
                ->has('modules'));
    });
});

describe('store', function () {
    it('creates an operator with a lowercase username, hashed password, role and permissions', function () {
        $actor = operatorManager();

        $this->actingAs($actor)
            ->post(route('operator.store'), operatorStorePayload(['username' => 'New-Operator', 'permissions' => ['operator.read']]))
            ->assertRedirect(route('operator.index'))
            ->assertSessionHas('success', 'Operator created.');

        $operator = Operator::query()->where('username', 'new-operator')->firstOrFail();

        expect(Hash::check('secret123', $operator->password))->toBeTrue()
            ->and($operator->active)->toBeTrue()
            ->and($operator->getRoleNames()->all())->toBe(['manager'])
            ->and($operator->getDirectPermissions()->pluck('name')->all())->toBe(['operator.read']);
    });

    it('creates an inactive operator without permissions when the switch and the matrix are left empty', function () {
        $this->actingAs(operatorManager())->post(route('operator.store'), operatorStorePayload(['active' => null]));

        $operator = Operator::query()->where('username', 'new-operator')->firstOrFail();

        expect($operator->active)->toBeFalse()
            ->and($operator->getDirectPermissions())->toBeEmpty();
    });

    it('rejects an invalid form', function (array $overrides, string $field) {
        $actor = operatorManager();
        Operator::factory()->create(['username' => 'taken', 'email' => 'taken@example.com']);
        Role::findOrCreate('superadmin');
        Permission::findOrCreate('role.delete');

        $this->actingAs($actor)
            ->post(route('operator.store'), operatorStorePayload($overrides))
            ->assertSessionHasErrors($field);

        expect(Operator::query()->where('username', 'new-operator')->exists())->toBeFalse();
    })->with([
        'taken username' => [['username' => 'TAKEN'], 'username'],
        'taken email' => [['email' => 'taken@example.com'], 'email'],
        'short password' => [['password' => '123'], 'password'],
        'role the actor cannot assign' => [['role' => 'superadmin'], 'role'],
        'permission the actor does not hold' => [['permissions' => ['role.delete']], 'permissions.0'],
    ]);
});

describe('edit', function () {
    it('renders the form with the operator\'s values', function () {
        $actor = operatorManager();
        $target = Operator::factory()->blocked()->withRole('manager')->create(['login_attempt' => 3]);
        $target->givePermissionTo('operator.read');

        $this->actingAs($actor)
            ->get(route('operator.edit', $target))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Operator::Edit')
                ->where('operator.username', $target->username)
                ->where('operator.role', 'manager')
                ->where('operator.permissions', ['operator.read'])
                ->where('operator.blocked', true)
                ->where('operator.blocked_reason', 'Test blocked')
                ->where('operator.login_attempt', 3)
                ->missing('operator.password')
                ->has('roles')
                ->has('permissions')
                ->has('modules'));
    });

    it('returns 403 for an operator the actor may not manage', function (Closure $target) {
        $actor = operatorManager();
        $target = $target();

        $this->actingAs($actor)->get(route('operator.edit', $target))->assertForbidden();
        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target))->assertForbidden();
    })->with([
        'superadmin' => [fn () => Operator::factory()->superadmin()->create()],
        'role with more permissions' => [fn () => Operator::factory()->withPermissions(['role.delete'])->create()],
        'direct permission the actor lacks' => [fn () => tap(Operator::factory()->create(), fn (Operator $operator) => $operator->givePermissionTo(Permission::findOrCreate('role.delete')))],
        'not editable' => [fn () => Operator::factory()->create(['can_update' => false])],
    ]);

    it('lets a superadmin edit another superadmin', function () {
        $target = Operator::factory()->superadmin()->create();

        $this->actingAs(Operator::factory()->superadmin()->create())->get(route('operator.edit', $target))->assertOk();
    });
});

describe('update', function () {
    it('saves the fields, role and permissions and keeps the password when left blank', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();
        $passwordHash = $target->password;
        Role::factory()->withPermissions(['operator.read'])->create(['name' => 'viewer']);

        $this->actingAs($actor)
            ->put(route('operator.update', $target), operatorUpdatePayload($target, [
                'role' => 'viewer',
                'fullname' => 'Renamed',
                'active' => null,
                'password' => '',
                'permissions' => ['operator.update'],
            ]))
            ->assertRedirect(route('operator.index'))
            ->assertSessionHas('success', 'Operator updated.');

        $target->refresh();

        expect($target->fullname)->toBe('Renamed')
            ->and($target->active)->toBeFalse()
            ->and($target->password)->toBe($passwordHash)
            ->and($target->getRoleNames()->all())->toBe(['viewer'])
            ->and($target->getDirectPermissions()->pluck('name')->all())->toBe(['operator.update']);

        $log = OperatorLog::query()->where('event', 'updated')->where('subject_id', $target->id)->where('context->access', true)->sole();

        expect($log->before?->getArrayCopy())->toBe(['roles' => ['manager'], 'permissions' => []])
            ->and($log->after?->getArrayCopy())->toBe(['roles' => ['viewer'], 'permissions' => ['operator.update']]);
    });

    it('replaces the password with a hashed new one', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();

        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target, ['password' => 'changed123']));

        expect(Hash::check('changed123', $target->refresh()->password))->toBeTrue();
    });

    it('blocks an operator with a reason', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();

        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target, ['blocked' => '1', 'blocked_reason' => 'Left the company']));

        $target->refresh();

        expect($target->blocked)->toBeTrue()
            ->and($target->blocked_reason)->toBe('Left the company');
    });

    it('clears the reason and the failed sign-in counter when unblocking', function () {
        $actor = operatorManager();
        $target = Operator::factory()->blocked()->withRole('manager')->create(['login_attempt' => 6]);

        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target, ['blocked_reason' => 'ignored']));

        $target->refresh();

        expect($target->blocked)->toBeFalse()
            ->and($target->blocked_reason)->toBeNull()
            ->and($target->login_attempt)->toBe(0);
    });

    it('keeps its own email unique check from failing', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create(['email' => 'same@example.com']);
        Operator::factory()->create(['email' => 'other@example.com']);

        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target))->assertSessionHasNoErrors();
        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target, ['email' => 'other@example.com']))->assertSessionHasErrors('email');
    });

    it('rejects a role or permission the actor cannot hand out', function (array $overrides, string $field) {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();
        Role::findOrCreate('superadmin');
        Permission::findOrCreate('role.delete');

        $this->actingAs($actor)->put(route('operator.update', $target), operatorUpdatePayload($target, $overrides))->assertSessionHasErrors($field);

        expect($target->refresh()->getRoleNames()->all())->toBe(['manager']);
    })->with([
        'superadmin role' => [['role' => 'superadmin'], 'role'],
        'permission not held' => [['permissions' => ['role.delete']], 'permissions.0'],
    ]);

    it('refuses to deactivate or block the actor\'s own account', function (array $overrides, string $field) {
        $actor = operatorManager();

        $this->actingAs($actor)
            ->put(route('operator.update', $actor), operatorUpdatePayload($actor, $overrides))
            ->assertSessionHasErrors([$field => 'You cannot deactivate or block your own account.']);

        expect($actor->refresh()->active)->toBeTrue()
            ->and($actor->blocked)->toBeFalse();
    })->with([
        'deactivate' => [['active' => null], 'active'],
        'block' => [['blocked' => '1'], 'blocked'],
    ]);
});

describe('destroy', function () {
    it('archives a live operator, then deletes it permanently', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();

        $this->actingAs($actor)
            ->delete(route('operator.destroy', $target->id))
            ->assertRedirect(route('operator.index'))
            ->assertSessionHas('success', 'Operator archived.');

        $this->assertSoftDeleted($target);

        $this->actingAs($actor)
            ->delete(route('operator.destroy', $target->id))
            ->assertSessionHas('success', 'Operator permanently deleted.');

        $this->assertModelMissing($target);
    });

    it('returns 403 for the actor\'s own account, an undeletable or an outranking operator', function (Closure $target) {
        $actor = operatorManager();
        $target = $target($actor);

        $this->actingAs($actor)->delete(route('operator.destroy', $target->id))->assertForbidden();

        $this->assertNotSoftDeleted($target);
    })->with([
        'self' => [fn (Operator $actor) => $actor],
        'not deletable' => [fn () => Operator::factory()->create(['can_delete' => false])],
        'superadmin' => [fn () => Operator::factory()->superadmin()->create()],
    ]);
});

describe('restore', function () {
    it('brings an archived operator back', function () {
        $actor = operatorManager();
        $target = Operator::factory()->withRole('manager')->create();
        $target->delete();

        $this->actingAs($actor)
            ->patch(route('operator.restore', $target->id))
            ->assertRedirect(route('operator.index'))
            ->assertSessionHas('success', 'Operator restored.');

        $this->assertNotSoftDeleted($target);
    });

    it('returns 404 for an operator that is not archived', function () {
        $target = Operator::factory()->create();

        $this->actingAs(operatorManager())->patch(route('operator.restore', $target->id))->assertNotFound();
    });

    it('returns 403 for an archived operator that outranks the actor', function () {
        $target = Operator::factory()->superadmin()->create();
        $target->delete();

        $this->actingAs(operatorManager())->patch(route('operator.restore', $target->id))->assertForbidden();

        $this->assertSoftDeleted($target);
    });
});

describe('bulk', function () {
    it('deactivates the selected operators it may manage and skips the rest', function () {
        $actor = operatorManager();
        $managed = Operator::factory()->withRole('manager')->create();
        $locked = Operator::factory()->withRole('manager')->create(['can_update' => false]);
        $superadmin = Operator::factory()->superadmin()->create();

        $this->actingAs($actor)
            ->patch(route('operator.bulk'), ['id' => [$actor->id, $managed->id, $locked->id, $superadmin->id], 'type' => 'update', 'active' => false])
            ->assertRedirect(route('operator.index'))
            ->assertSessionHas('success', 'Bulk action applied to 1/4 operators.');

        expect($managed->refresh()->active)->toBeFalse()
            ->and($locked->refresh()->active)->toBeTrue()
            ->and($superadmin->refresh()->active)->toBeTrue()
            ->and($actor->refresh()->active)->toBeTrue();
    });

    it('archives live and purges archived operators', function () {
        $actor = operatorManager();
        $live = Operator::factory()->withRole('manager')->create();
        $archived = Operator::factory()->withRole('manager')->create();
        $archived->delete();

        $this->actingAs($actor)
            ->patch(route('operator.bulk'), ['id' => [$live->id, $archived->id], 'type' => 'delete'])
            ->assertSessionHas('success', 'Bulk action applied to 2/2 operators.');

        $this->assertSoftDeleted($live);
        $this->assertModelMissing($archived);
    });

    it('returns 403 for a bulk delete without the delete permission', function () {
        $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
        $target = Operator::factory()->create();

        $this->actingAs($actor)->patch(route('operator.bulk'), ['id' => [$target->id], 'type' => 'delete'])->assertForbidden();

        $this->assertNotSoftDeleted($target);
    });

    it('requires the active flag for a bulk update', function () {
        $target = Operator::factory()->create();

        $this->actingAs(operatorManager())->patch(route('operator.bulk'), ['id' => [$target->id], 'type' => 'update'])->assertSessionHasErrors('active');
    });
});
