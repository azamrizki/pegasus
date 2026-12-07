<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function permissionActor(array $permissions): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

/**
 * Names in the permission table JSON, in the order returned.
 *
 * @return list<string>
 */
function permissionTableNames(TestResponse $response): array
{
    return array_column($response->assertOk()->assertJsonPath('success', true)->json('data.data'), 'name');
}

describe('index', function () {
    it('renders the permission list', function () {
        $this->actingAs(permissionActor(['permission.read']))
            ->get(route('permission.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Permission::Index')->has('pageHeader'));
    });

    it('forbids an operator without permission.read', function () {
        $this->actingAs(permissionActor(['role.read']))->get(route('permission.index'))->assertForbidden();
    });
});

describe('table', function () {
    it('returns a page of permissions sorted by name', function () {
        $actor = permissionActor(['permission.read']);
        Permission::findOrCreate('report.read');

        $response = $this->actingAs($actor)->getJson(route('permission.table'));

        expect(permissionTableNames($response))->toBe(['permission.read', 'report.read'])
            ->and($response->json('data.data.0'))->toHaveKeys(['id', 'name', 'guard_name', 'created_at'])
            ->and($response->json('data.per_page'))->toBe(25);
    });

    it('filters by name and by action suffix, and sorts on request', function () {
        $actor = permissionActor(['permission.read']);
        foreach (['report.read', 'report.delete', 'invoice.delete'] as $name) {
            Permission::findOrCreate($name);
        }

        $bySearch = $this->actingAs($actor)->getJson(route('permission.table', ['search' => 'report', 'sortColumn' => 'name', 'sortDir' => 'desc']));
        $byAction = $this->actingAs($actor)->getJson(route('permission.table', ['action' => 'delete']));

        expect(permissionTableNames($bySearch))->toBe(['report.read', 'report.delete'])
            ->and(permissionTableNames($byAction))->toBe(['invoice.delete', 'report.delete']);
    });

    it('rejects an action filter that is not a single word', function () {
        $this->actingAs(permissionActor(['permission.read']))
            ->getJson(route('permission.table', ['action' => '%']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('action');
    });

    it('reports the unfiltered row count only while a search or filter is active', function () {
        $actor = permissionActor(['permission.read']);
        foreach (['report.read', 'report.delete'] as $name) {
            Permission::findOrCreate($name);
        }

        $this->actingAs($actor)->getJson(route('permission.table'))->assertJsonPath('summary.unfiltered', null);
        $this->actingAs($actor)->getJson(route('permission.table', ['action' => 'delete']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('summary.unfiltered', 3);
    });
});

describe('export', function () {
    it('downloads the matching permissions as CSV and audits the export', function () {
        $actor = permissionActor(['permission.read']);
        Permission::findOrCreate('report.read');

        $content = $this->actingAs($actor)->get(route('permission.export', ['search' => 'report']))->streamedContent();
        $lines = preg_split('/\r?\n/', trim(substr($content, 3))) ?: [];

        expect($lines)->toBe(['Name,Guard', 'report.read,web'])
            ->and(OperatorLog::query()->where('event', 'exported')->sole()->context['table'] ?? null)->toBe('permission');
    });
});

describe('create', function () {
    it('renders the form', function () {
        $this->actingAs(permissionActor(['permission.create']))
            ->get(route('permission.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Permission::Create'));
    });
});

describe('store', function () {
    it('creates the permission and audits it', function () {
        $actor = permissionActor(['permission.create']);

        $this->actingAs($actor)
            ->post(route('permission.store'), ['name' => 'report.export'])
            ->assertRedirect(route('permission.index'))
            ->assertSessionHas('success', __('messages.permission.flash.created'));

        $permission = Permission::findByName('report.export');
        $log = OperatorLog::query()->where('event', 'created')->where('subject_id', $permission->id)->sole();

        expect($permission->guard_name)->toBe('web')
            ->and($log->operator_id)->toBe($actor->id)
            ->and($log->after?->getArrayCopy())->toBe(['name' => 'report.export', 'guard_name' => 'web']);
    });

    it('lets a superadmin use a new permission at once', function () {
        $actor = Operator::factory()->superadmin()->create();

        $this->actingAs($actor)->post(route('permission.store'), ['name' => 'report.export']);

        $this->actingAs($actor)
            ->get(route('role.create'))
            ->assertInertia(fn (Assert $page) => $page->where('permissions', [['value' => 'report.export', 'label' => 'report.export']]));
    });

    it('requires a unique name', function () {
        $actor = permissionActor(['permission.create']);

        $this->actingAs($actor)->post(route('permission.store'), [])->assertSessionHasErrors([
            'name' => __('validation.required', ['attribute' => __('messages.permission.fields.name')]),
        ]);
        $this->actingAs($actor)->post(route('permission.store'), ['name' => 'permission.create'])->assertSessionHasErrors('name');
    });

    it('forbids storing without permission.create', function () {
        $this->actingAs(permissionActor(['permission.read']))->post(route('permission.store'), ['name' => 'x.read'])->assertForbidden();

        expect(Permission::query()->where('name', 'x.read')->exists())->toBeFalse();
    });
});

describe('edit', function () {
    it('renders the form with the permission', function () {
        $permission = Permission::findOrCreate('report.read');

        $this->actingAs(permissionActor(['permission.update']))
            ->get(route('permission.edit', $permission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Permission::Edit')
                ->where('permission', ['id' => $permission->id, 'name' => 'report.read']));
    });
});

describe('update', function () {
    it('renames the permission and audits it', function () {
        $permission = Permission::findOrCreate('report.read');

        $this->actingAs(permissionActor(['permission.update']))
            ->put(route('permission.update', $permission), ['name' => 'report.view'])
            ->assertRedirect(route('permission.index'))
            ->assertSessionHas('success', __('messages.permission.flash.updated'));

        $log = OperatorLog::query()->where('event', 'updated')->where('subject_id', $permission->id)->sole();

        expect($permission->refresh()->name)->toBe('report.view')
            ->and($log->before?->getArrayCopy())->toMatchArray(['name' => 'report.read'])
            ->and($log->after?->getArrayCopy())->toMatchArray(['name' => 'report.view']);
    });

    it('keeps its own name without a uniqueness error but refuses another permission\'s', function () {
        $actor = permissionActor(['permission.update']);
        $permission = Permission::findOrCreate('report.read');

        $this->actingAs($actor)->put(route('permission.update', $permission), ['name' => 'report.read'])->assertSessionHasNoErrors();
        $this->actingAs($actor)->put(route('permission.update', $permission), ['name' => 'permission.update'])->assertSessionHasErrors('name');
    });

    it('forbids renaming without permission.update', function () {
        $permission = Permission::findOrCreate('report.read');

        $this->actingAs(permissionActor(['permission.read']))->put(route('permission.update', $permission), ['name' => 'x'])->assertForbidden();

        expect($permission->refresh()->name)->toBe('report.read');
    });
});

describe('destroy', function () {
    it('deletes the permission, takes it from roles and audits it', function () {
        $role = Role::factory()->withPermissions(['report.read'])->create();
        $permission = Permission::findByName('report.read');

        $this->actingAs(permissionActor(['permission.delete']))
            ->delete(route('permission.destroy', $permission))
            ->assertRedirect(route('permission.index'))
            ->assertSessionHas('success', __('messages.permission.flash.deleted'));

        expect(Permission::query()->whereKey($permission->id)->exists())->toBeFalse()
            ->and($role->refresh()->permissions)->toBeEmpty()
            ->and(OperatorLog::query()->where('event', 'deleted')->where('subject_id', $permission->id)->exists())->toBeTrue();
    });

    it('forbids deleting without permission.delete', function () {
        $permission = Permission::findOrCreate('report.read');

        $this->actingAs(permissionActor(['permission.read']))->delete(route('permission.destroy', $permission))->assertForbidden();

        expect(Permission::query()->whereKey($permission->id)->exists())->toBeTrue();
    });
});
