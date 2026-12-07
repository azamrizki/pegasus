<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\ModuleSeeder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function roleActor(array $permissions): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * Rows of a streamed role CSV export, header row first, BOM stripped.
 *
 * @return list<list<string|null>>
 */
function roleCsvRows(TestResponse $response): array
{
    $lines = preg_split('/\r?\n/', trim(substr($response->streamedContent(), 3))) ?: [];

    return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);
}

/**
 * The role table JSON rows keyed by role name.
 *
 * @return array<string, array<string, mixed>>
 */
function roleTableRows(TestResponse $response): array
{
    return collect($response->json('data.data'))->keyBy('name')->all();
}

describe('index', function () {
    it('renders the role list', function () {
        $this->actingAs(roleActor(['role.read']))
            ->get(route('role.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Role::Index')->has('pageHeader'));
    });

    it('forbids an operator without role.read', function () {
        $this->actingAs(roleActor(['operator.read']))->get(route('role.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('role.index'))->assertRedirect(route('auth.login'));
    });
});

describe('table', function () {
    it('returns a page of roles with operator counts, a permission summary and whether each may be edited', function () {
        foreach (['a.read', 'b.read', 'a.create'] as $name) {
            Permission::findOrCreate($name);
        }
        $actor = roleActor(['role.read', 'a.read', 'b.read']);
        $readers = Role::factory()->withPermissions(['a.read', 'b.read'])->create(['name' => 'readers']);
        Role::factory()->withPermissions(['a.read', 'a.create'])->create(['name' => 'writers']);
        Role::findOrCreate('superadmin');
        Operator::factory()->count(2)->create()->each(fn (Operator $operator) => $operator->assignRole($readers));

        $response = $this->actingAs($actor)->getJson(route('role.table'))->assertOk()->assertJsonPath('success', true);
        $rows = roleTableRows($response);

        expect($rows['readers'])->toMatchArray([
            'operators_count' => 2,
            'permissions_summary' => ['read' => '2', 'create' => '0', 'update' => '0', 'delete' => '0'],
            'active' => true,
            'manageable' => true,
        ])
            ->and($rows['writers']['permissions_summary'])->toMatchArray(['read' => '1', 'create' => 'all'])
            ->and($rows['writers']['manageable'])->toBeFalse()
            ->and($rows['superadmin']['manageable'])->toBeFalse()
            ->and($rows['readers'])->not->toHaveKey('permissions')
            ->and($response->json('data.total'))->toBe(4);
    });

    it('marks every role but superadmin editable for a superadmin', function () {
        Role::factory()->withPermissions(['x.delete'])->create(['name' => 'deleters']);

        $rows = roleTableRows($this->actingAs(Operator::factory()->superadmin()->create())->getJson(route('role.table')));

        expect($rows['deleters']['manageable'])->toBeTrue()
            ->and($rows['superadmin']['manageable'])->toBeFalse();
    });

    it('filters by name and 2FA requirement and sorts on request', function () {
        $actor = roleActor(['role.read']);
        Role::factory()->requiresTwoFactor()->create(['name' => 'audit-strict']);
        Role::factory()->create(['name' => 'audit-loose']);
        Role::factory()->requiresTwoFactor()->create(['name' => 'other-strict']);

        $search = $this->actingAs($actor)->getJson(route('role.table', ['search' => 'audit', 'sortColumn' => 'name', 'sortDir' => 'desc']));
        $strict = $this->actingAs($actor)->getJson(route('role.table', ['requires_2fa' => '1']));

        expect(array_column($search->json('data.data'), 'name'))->toBe(['audit-strict', 'audit-loose'])
            ->and(array_column($strict->json('data.data'), 'name'))->toBe(['audit-strict', 'other-strict']);
    });

    it('falls back to the name order for a column outside the whitelist', function () {
        $actor = roleActor(['role.read']);
        Role::factory()->create(['name' => 'zeta']);
        Role::factory()->create(['name' => 'alpha']);

        $names = array_column($this->actingAs($actor)->getJson(route('role.table', ['sortColumn' => 'guard_name; drop']))->json('data.data'), 'name');

        expect($names)->toHaveCount(3)
            ->and($names)->toBe(collect($names)->sort()->values()->all());
    });

    it('reports the unfiltered row count only while a search or filter is active', function () {
        $actor = roleActor(['role.read']);
        Role::factory()->requiresTwoFactor()->create(['name' => 'audit-strict']);
        Role::factory()->create(['name' => 'audit-loose']);
        $roles = Role::query()->count();

        $this->actingAs($actor)->getJson(route('role.table'))->assertJsonPath('summary.unfiltered', null);
        $this->actingAs($actor)->getJson(route('role.table', ['search' => 'audit']))
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('summary.unfiltered', $roles);
        $this->actingAs($actor)->getJson(route('role.table', ['requires_2fa' => '1']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('summary.unfiltered', $roles);
    });
});

describe('export', function () {
    it('downloads the matching roles as CSV with the table columns', function () {
        $actor = roleActor(['role.read']);
        Role::factory()->requiresTwoFactor()->create(['name' => 'needs-2fa']);

        $rows = roleCsvRows($this->actingAs($actor)->get(route('role.export', ['search' => 'needs-2fa'])));

        expect($rows[0])->toBe(['Name', 'Operator', 'Read', 'Create', 'Update', 'Delete', '2FA', 'Status', 'Created'])
            ->and($rows)->toHaveCount(2)
            ->and(array_combine($rows[0], $rows[1]))->toMatchArray(['Name' => 'needs-2fa', '2FA' => 'Required', 'Status' => 'Active']);
    });

    it('forbids the export without role.read', function () {
        $this->actingAs(roleActor(['operator.read']))->get(route('role.export'))->assertForbidden();
    });
});

describe('create', function () {
    it('offers only the permissions the operator holds, and the menu rows', function () {
        $this->seed(ModuleSeeder::class);
        Permission::findOrCreate('secret.read');
        $actor = roleActor(['role.create', 'operator.read']);

        $this->actingAs($actor)
            ->get(route('role.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Role::Create')
                ->where('permissions', [['value' => 'operator.read', 'label' => 'operator.read'], ['value' => 'role.create', 'label' => 'role.create']])
                ->has('modules.0', fn (Assert $row) => $row->hasAll(['label', 'slug', 'depth'])));
    });

    it('forbids the form without role.create', function () {
        $this->actingAs(roleActor(['role.read']))->get(route('role.create'))->assertForbidden();
    });
});

describe('store', function () {
    it('creates the role with its permissions and audits it', function () {
        $actor = roleActor(['role.create', 'operator.read', 'operator.update']);

        $this->actingAs($actor)
            ->post(route('role.store'), ['name' => 'support', 'requires_2fa' => '1', 'permissions' => ['operator.read', 'operator.update']])
            ->assertRedirect(route('role.index'))
            ->assertSessionHas('success', __('messages.role.flash.created'));

        $role = Role::findByName('support');
        $log = OperatorLog::query()->where('event', 'created')->where('subject_type', $role->getMorphClass())->sole();

        expect($role->requires_2fa)->toBeTrue()
            ->and($role->permissions->pluck('name')->sort()->values()->all())->toBe(['operator.read', 'operator.update'])
            ->and($log->operator_id)->toBe($actor->id)
            ->and($log->after?->getArrayCopy())->toBe(['name' => 'support', 'requires_2fa' => true, 'permissions' => ['operator.read', 'operator.update']]);
    });

    it('creates a role without permissions when none are ticked', function () {
        $this->actingAs(roleActor(['role.create']))
            ->post(route('role.store'), ['name' => 'empty'])
            ->assertRedirect(route('role.index'));

        expect(Role::findByName('empty')->permissions)->toBeEmpty()
            ->and(Role::findByName('empty')->requires_2fa)->toBeFalse();
    });

    it('rejects a permission the operator does not hold', function () {
        Permission::findOrCreate('role.delete');

        $this->actingAs(roleActor(['role.create']))
            ->post(route('role.store'), ['name' => 'escalate', 'permissions' => ['role.create', 'role.delete']])
            ->assertSessionHasErrors('permissions.1');

        expect(Role::query()->where('name', 'escalate')->exists())->toBeFalse();
    });

    it('requires a unique name', function () {
        $actor = roleActor(['role.create']);
        Role::factory()->create(['name' => 'taken']);

        $this->actingAs($actor)->post(route('role.store'), [])->assertSessionHasErrors([
            'name' => __('validation.required', ['attribute' => __('messages.role.fields.name')]),
        ]);
        $this->actingAs($actor)->post(route('role.store'), ['name' => 'taken'])->assertSessionHasErrors('name');
    });

    it('forbids storing without role.create', function () {
        $this->actingAs(roleActor(['role.read']))->post(route('role.store'), ['name' => 'nope'])->assertForbidden();

        expect(Role::query()->where('name', 'nope')->exists())->toBeFalse();
    });
});

describe('edit', function () {
    it('renders the form with the role and its permission names', function () {
        $actor = roleActor(['role.update', 'operator.read']);
        $role = Role::factory()->requiresTwoFactor()->withPermissions(['operator.read'])->create(['name' => 'viewer']);

        $this->actingAs($actor)
            ->get(route('role.edit', $role))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Role::Edit')
                ->where('role', ['id' => $role->id, 'name' => 'viewer', 'requires_2fa' => true, 'permissions' => ['operator.read']])
                ->has('permissions', 2)
                ->has('modules'));
    });

    it('refuses with 403 to open a role granting more than the operator holds', function () {
        $actor = roleActor(['role.update']);
        $role = Role::factory()->withPermissions(['operator.delete'])->create();

        $this->actingAs($actor)->get(route('role.edit', $role))->assertForbidden();
    });

    it('refuses with 403 to open the superadmin role, even for a superadmin', function () {
        $actor = Operator::factory()->superadmin()->create();

        $this->actingAs($actor)->get(route('role.edit', Role::findByName('superadmin')))->assertForbidden();
    });
});

describe('update', function () {
    it('renames the role, replaces its permissions and audits the change', function () {
        $actor = roleActor(['role.update', 'operator.read', 'operator.update']);
        $role = Role::factory()->requiresTwoFactor()->withPermissions(['operator.read'])->create(['name' => 'viewer']);

        $this->actingAs($actor)
            ->put(route('role.update', $role), ['name' => 'editor', 'permissions' => ['operator.update']])
            ->assertRedirect(route('role.index'))
            ->assertSessionHas('success', __('messages.role.flash.updated'));

        $role->refresh();
        $log = OperatorLog::query()->where('event', 'updated')->where('subject_id', $role->id)->sole();

        expect($role->name)->toBe('editor')
            ->and($role->requires_2fa)->toBeFalse()
            ->and($role->permissions->pluck('name')->all())->toBe(['operator.update'])
            ->and($log->before?->getArrayCopy())->toBe(['name' => 'viewer', 'requires_2fa' => true, 'permissions' => ['operator.read']])
            ->and($log->after?->getArrayCopy())->toBe(['name' => 'editor', 'requires_2fa' => false, 'permissions' => ['operator.update']]);
    });

    it('keeps its own name without a uniqueness error', function () {
        $role = Role::factory()->create(['name' => 'same']);

        $this->actingAs(roleActor(['role.update']))
            ->put(route('role.update', $role), ['name' => 'same'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('role.index'));
    });

    it('refuses with 403 to change a role granting more than the operator holds', function () {
        $actor = roleActor(['role.update', 'operator.read']);
        $role = Role::factory()->withPermissions(['operator.read', 'operator.delete'])->create(['name' => 'above']);

        $this->actingAs($actor)->put(route('role.update', $role), ['name' => 'hijacked', 'permissions' => ['operator.read']])->assertForbidden();

        expect($role->refresh()->name)->toBe('above')
            ->and($role->permissions)->toHaveCount(2);
    });

    it('refuses with 403 to change the superadmin role', function () {
        $actor = Operator::factory()->superadmin()->create();
        $superadmin = Role::findByName('superadmin');

        $this->actingAs($actor)->put(route('role.update', $superadmin), ['name' => 'root'])->assertForbidden();

        expect($superadmin->refresh()->name)->toBe('superadmin');
    });
});

describe('destroy', function () {
    it('deletes the role and audits it', function () {
        $actor = roleActor(['role.delete']);
        $role = Role::factory()->create(['name' => 'obsolete']);

        $this->actingAs($actor)
            ->delete(route('role.destroy', $role))
            ->assertRedirect(route('role.index'))
            ->assertSessionHas('success', __('messages.role.flash.deleted'));

        $log = OperatorLog::query()->where('event', 'deleted')->where('subject_id', $role->id)->sole();

        expect(Role::query()->whereKey($role->id)->exists())->toBeFalse()
            ->and($log->before?->getArrayCopy())->toBe(['name' => 'obsolete', 'requires_2fa' => false, 'permissions' => []]);
    });

    it('refuses with 403 to delete a role granting more than the operator holds', function () {
        $role = Role::factory()->withPermissions(['operator.delete'])->create();

        $this->actingAs(roleActor(['role.delete']))->delete(route('role.destroy', $role))->assertForbidden();

        expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();
    });

    it('refuses with 403 to delete the superadmin role', function () {
        $actor = Operator::factory()->superadmin()->create();

        $this->actingAs($actor)->delete(route('role.destroy', Role::findByName('superadmin')))->assertForbidden();

        expect(Role::query()->where('name', 'superadmin')->exists())->toBeTrue();
    });

    it('forbids deleting without role.delete', function () {
        $role = Role::factory()->create();

        $this->actingAs(roleActor(['role.read']))->delete(route('role.destroy', $role))->assertForbidden();

        expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();
    });
});
