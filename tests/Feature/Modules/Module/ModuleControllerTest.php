<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Permission;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Operator::factory()->superadmin()->create();
    $this->group = ModuleGroup::query()->create(['alias' => 'access', 'label' => 'Access', 'order' => 1]);
    $this->otherGroup = ModuleGroup::query()->create(['alias' => 'audit', 'label' => 'Audit', 'order' => 2]);
});

/**
 * A live menu entry; top-level in the test group unless a parent is given.
 *
 * @param  array<string, mixed>  $attributes
 */
function menuEntry(array $attributes = []): Module
{
    $alias = $attributes['alias'] ?? fake()->unique()->slug(2);

    return Module::query()->create([
        'name' => $alias,
        'alias' => $alias,
        'label' => ucfirst((string) $alias),
        'module_groups_id' => isset($attributes['parent_id']) ? null : test()->group->id,
        'order' => 1,
        ...$attributes,
    ]);
}

/**
 * A valid create/edit payload, top-level in the test group.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function menuEntryPayload(array $overrides = []): array
{
    return [
        'module_groups_id' => test()->group->id,
        'name' => 'Report',
        'label' => 'daily reports',
        'icon' => 'tabler:report',
        'url' => '/report',
        'route_name' => 'report.index',
        'active' => '1',
        ...$overrides,
    ];
}

/**
 * Fills the two test groups with a menu tree to sort and keeps each entry on the test case:
 * dashboard and demo in the first group, a container with the operator and role sub-menus in the second.
 */
function buildModuleSortTree(): void
{
    $test = test();

    $test->dashboard = Module::query()->create(['name' => 'dashboard', 'alias' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'tabler:dashboard', 'module_groups_id' => $test->group->id, 'order' => 1]);
    $test->demo = Module::query()->create(['name' => 'demo', 'alias' => 'demo', 'label' => 'Demo', 'module_groups_id' => $test->group->id, 'order' => 2]);
    $test->root = Module::query()->create(['name' => 'access', 'alias' => 'access-root', 'label' => 'Access', 'module_groups_id' => $test->otherGroup->id, 'order' => 1]);
    $test->operator = Module::query()->create(['name' => 'operator', 'alias' => 'operator', 'label' => 'Operators', 'parent_id' => $test->root->id, 'order' => 1]);
    $test->role = Module::query()->create(['name' => 'role', 'alias' => 'role', 'label' => 'Roles', 'parent_id' => $test->root->id, 'order' => 2]);
}

it('sends guests to the login page', function () {
    $this->get(route('module.index'))->assertRedirect(route('auth.login'));
});

it('refuses operators without the module permission', function () {
    $operator = Operator::factory()->withPermissions(['module-group.read'])->create();

    $this->actingAs($operator)->get(route('module.index'))->assertForbidden();
    $this->actingAs($operator)->getJson(route('module.table'))->assertForbidden();
    $this->actingAs($operator)->post(route('module.store'), menuEntryPayload())->assertForbidden();

    expect(Module::query()->where('alias', 'report')->exists())->toBeFalse();
});

it('lets a reader list but not change the menu', function () {
    $reader = Operator::factory()->withPermissions(['module.read'])->create();
    $entry = menuEntry();

    $this->actingAs($reader)->get(route('module.index'))->assertOk();
    $this->actingAs($reader)->get(route('module.edit', $entry->id))->assertForbidden();
    $this->actingAs($reader)->patch(route('module.reorder'), ['scope' => 'group', 'ordered_ids' => [$this->group->id]])->assertForbidden();
});

it('shows changes in the cached sidebar menu', function () {
    $this->actingAs($this->admin)->getJson(route('api.modules'))->assertJsonCount(0, 'modules');

    $this->post(route('module.store'), menuEntryPayload());
    $this->getJson(route('api.modules'))->assertJsonPath('modules.0.alias', 'report');

    $id = Module::query()->where('alias', 'report')->value('id');
    $this->put(route('module.update', $id), menuEntryPayload(['label' => 'Renamed']));
    $this->getJson(route('api.modules'))->assertJsonPath('modules.0.label', 'Renamed');

    $this->delete(route('module.destroy', $id));
    $this->getJson(route('api.modules'))->assertJsonCount(0, 'modules');
});

describe('index', function () {
    it('renders the index page with the module page header', function () {
        menuEntry(['alias' => 'module', 'label' => 'Modules', 'icon' => 'tabler:apps']);

        $this->actingAs($this->admin)
            ->get(route('module.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Module::module/Index')
                ->where('pageHeader', ['label' => 'Modules', 'icon' => 'tabler:apps']));
    });
});

describe('table', function () {
    it('returns table rows with their group and parent', function () {
        $parent = menuEntry(['alias' => 'access-root', 'label' => 'Access']);
        menuEntry(['alias' => 'operator', 'label' => 'Operators', 'parent_id' => $parent->id]);

        $this->actingAs($this->admin)
            ->getJson(route('module.table', ['sortColumn' => 'label', 'sortDir' => 'desc']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.label', 'Operators')
            ->assertJsonPath('data.data.0.parent.label', 'Access')
            ->assertJsonPath('data.data.0.group', null)
            ->assertJsonPath('data.data.1.group.label', 'Access');
    });

    it('narrows the rows to the search, the status or the requested page', function (array $query, int $total, string $alias) {
        menuEntry(['alias' => 'operator', 'label' => 'Operators', 'url' => '/operator']);
        menuEntry(['alias' => 'role', 'label' => 'Roles', 'url' => '/roles', 'active' => false]);
        menuEntry(['alias' => 'permission', 'label' => 'Permissions', 'url' => '/permissions']);

        $this->actingAs($this->admin)
            ->getJson(route('module.table', $query))
            ->assertJsonPath('data.total', $total)
            ->assertJsonPath('data.data.0.alias', $alias);
    })->with([
        'search' => [['search' => 'roles'], 1, 'role'],
        'inactive only' => [['active' => '0'], 1, 'role'],
        'second page' => [['perPage' => 2, 'page' => 2, 'sortColumn' => 'label'], 3, 'role'],
    ]);

    it('shows only archived entries in the archive', function () {
        menuEntry(['alias' => 'live']);
        menuEntry(['alias' => 'gone'])->delete();

        $this->actingAs($this->admin)
            ->getJson(route('module.table', ['archive' => '1']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.alias', 'gone');
    });

    it('falls back to the menu order for an unknown sort column', function () {
        menuEntry(['alias' => 'second', 'order' => 2]);
        menuEntry(['alias' => 'first', 'order' => 1]);

        $this->actingAs($this->admin)
            ->getJson(route('module.table', ['sortColumn' => 'password']))
            ->assertJsonPath('data.data.0.alias', 'first');
    });

    it('reports the unfiltered row count, archive switch kept, only while a search or filter is active', function (array $query, ?int $unfiltered) {
        menuEntry(['alias' => 'operator', 'label' => 'Operators']);
        menuEntry(['alias' => 'role', 'label' => 'Roles', 'active' => false]);
        menuEntry(['alias' => 'gone'])->delete();

        $this->actingAs($this->admin)
            ->getJson(route('module.table', $query))
            ->assertJsonPath('summary.unfiltered', $unfiltered)
            ->assertJsonPath('summary.totals', []);
    })->with([
        'no filter' => [[], null],
        'search' => [['search' => 'roles'], 2],
        'status' => [['active' => '1'], 2],
        'archive' => [['archive' => '1', 'search' => 'nothing'], 1],
    ]);
});

describe('export', function () {
    it('exports the matching rows as CSV', function () {
        $parent = menuEntry(['alias' => 'access-root', 'label' => 'Access']);
        menuEntry(['alias' => 'operator', 'label' => 'Operators', 'icon' => 'tabler:users', 'url' => '/operator', 'parent_id' => $parent->id]);

        $response = $this->actingAs($this->admin)->get(route('module.export', ['search' => 'operator']));

        $response->assertOk()->assertDownload();
        $lines = array_map(str_getcsv(...), array_filter(explode("\n", str_replace("\r", '', ltrim($response->streamedContent(), "\u{FEFF}")))));

        expect($lines[0])->toBe(['Label', 'Name', 'Icon', 'Group', 'URL', 'Order', 'Active'])
            ->and($lines)->toHaveCount(2)
            ->and($lines[1])->toBe(['Operators', 'operator', 'tabler:users', 'under Access', '/operator', '1', 'Active']);
    });

    it('returns 422 for an unknown export format', function () {
        $this->actingAs($this->admin)->get(route('module.export', ['format' => 'pdf']))->assertUnprocessable();
    });
});

describe('sort', function () {
    beforeEach(function () {
        buildModuleSortTree();
    });

    it('renders the menu tree in its current order', function () {
        $this->actingAs($this->admin)
            ->get(route('module.sort'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Module::module/Sort')
                ->has('groups', 2)
                ->where('groups.0.label', 'Access')
                ->where('groups.0.modules.0', ['id' => $this->dashboard->id, 'label' => 'Dashboard', 'icon' => 'tabler:dashboard', 'children' => []])
                ->where('groups.1.modules.0.children', [
                    ['id' => $this->operator->id, 'label' => 'Operators', 'icon' => null],
                    ['id' => $this->role->id, 'label' => 'Roles', 'icon' => null],
                ]));
    });
});

describe('reorder', function () {
    beforeEach(function () {
        buildModuleSortTree();
    });

    it('reorders the groups', function () {
        $this->actingAs($this->admin)
            ->from(route('module.sort'))
            ->patch(route('module.reorder'), ['scope' => 'group', 'ordered_ids' => [$this->otherGroup->id, $this->group->id]])
            ->assertRedirect(route('module.sort'))
            ->assertSessionHas('success', 'Order updated.');

        expect($this->otherGroup->refresh()->order)->toBe(1)
            ->and($this->group->refresh()->order)->toBe(2);
    });

    it('reorders the entries of one group and the sub-menus of one parent', function () {
        $this->actingAs($this->admin);

        $this->patch(route('module.reorder'), ['scope' => 'module', 'container_id' => $this->group->id, 'ordered_ids' => [$this->demo->id, $this->dashboard->id]])->assertSessionHasNoErrors();
        $this->patch(route('module.reorder'), ['scope' => 'child', 'container_id' => $this->root->id, 'ordered_ids' => [$this->role->id, $this->operator->id]])->assertSessionHasNoErrors();

        expect($this->demo->refresh()->order)->toBe(1)
            ->and($this->dashboard->refresh()->order)->toBe(2)
            ->and($this->role->refresh()->order)->toBe(1)
            ->and($this->operator->refresh()->order)->toBe(2);
    });

    it('refuses ids from another level or container', function (Closure $payload) {
        $this->actingAs($this->admin)
            ->patch(route('module.reorder'), $payload->call($this))
            ->assertSessionHasErrors(['ordered_ids' => 'Items can only be sorted within their own level.']);

        expect($this->dashboard->refresh()->order)->toBe(1)
            ->and($this->operator->refresh()->order)->toBe(1);
    })->with([
        'a sub-menu among top-level entries' => [fn () => ['scope' => 'module', 'container_id' => $this->group->id, 'ordered_ids' => [$this->operator->id, $this->dashboard->id]]],
        'an entry of another group' => [fn () => ['scope' => 'module', 'container_id' => $this->otherGroup->id, 'ordered_ids' => [$this->dashboard->id, $this->root->id]]],
        'a top-level entry among sub-menus' => [fn () => ['scope' => 'child', 'container_id' => $this->root->id, 'ordered_ids' => [$this->dashboard->id, $this->operator->id]]],
        'an unknown group' => [fn () => ['scope' => 'group', 'ordered_ids' => [999, $this->group->id]]],
    ]);

    it('rejects a reorder without a container or ids', function () {
        $this->actingAs($this->admin)
            ->patch(route('module.reorder'), ['scope' => 'module', 'ordered_ids' => []])
            ->assertSessionHasErrors(['container_id', 'ordered_ids']);
    });

    it('writes one audit row and refreshes the cached sidebar menu', function () {
        $this->actingAs($this->admin)->getJson(route('api.modules'))->assertJsonPath('module_groups.0.alias', 'access');

        $this->patch(route('module.reorder'), ['scope' => 'group', 'ordered_ids' => [$this->otherGroup->id, $this->group->id]]);

        $this->getJson(route('api.modules'))
            ->assertJsonPath('module_groups.0.alias', 'audit')
            ->assertJsonPath('module_groups.0.order', 1);

        $logs = OperatorLog::query()->where('event', 'reordered')->get();
        expect($logs)->toHaveCount(1)
            ->and($logs[0]->context?->getArrayCopy())->toBe(['scope' => 'group', 'container_id' => null, 'ordered_ids' => [$this->otherGroup->id, $this->group->id]]);
    });
});

describe('create', function () {
    it('renders the create form with its choices', function () {
        $parent = menuEntry(['alias' => 'access-root', 'label' => 'Access']);
        menuEntry(['alias' => 'operator', 'parent_id' => $parent->id]);
        ModuleGroup::query()->create(['alias' => 'hidden', 'label' => 'Hidden', 'active' => false]);
        Permission::findOrCreate('operator.read');

        $this->actingAs($this->admin)
            ->get(route('module.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Module::module/Create')
                ->where('groupOptions', [['id' => $this->group->id, 'label' => 'Access'], ['id' => $this->otherGroup->id, 'label' => 'Audit']])
                ->where('parentOptions', [['id' => $parent->id, 'label' => 'Access']])
                ->where('permissionOptions', ['operator.read']));
    });
});

describe('store', function () {
    it('creates a routed entry with its own permissions handed to superadmin', function () {
        menuEntry(['alias' => 'first']);

        $this->actingAs($this->admin)
            ->post(route('module.store'), menuEntryPayload())
            ->assertRedirect(route('module.index'))
            ->assertSessionHas('success', 'Module created with permissions report.read/create/update/delete.');

        $module = Module::query()->where('alias', 'report')->firstOrFail();

        expect($module->label)->toBe('Daily Reports')
            ->and($module->module_groups_id)->toBe($this->group->id)
            ->and($module->order)->toBe(2)
            ->and($module->active)->toBeTrue()
            ->and($module->external)->toBeFalse()
            ->and($module->permission?->getArrayCopy())->toBe(['report.read'])
            ->and(Role::findByName('superadmin')->permissions->pluck('name')->sort()->values()->all())
            ->toBe(['report.create', 'report.delete', 'report.read', 'report.update']);
    });

    it('keeps hand-picked permissions instead of provisioning new ones', function () {
        Permission::findOrCreate('operator.read');

        $this->actingAs($this->admin)
            ->post(route('module.store'), menuEntryPayload(['permission' => ['operator.read']]))
            ->assertSessionHas('success', 'Module created.');

        expect(Module::query()->where('alias', 'report')->firstOrFail()->permission?->getArrayCopy())->toBe(['operator.read'])
            ->and(Permission::query()->where('name', 'like', 'report.%')->exists())->toBeFalse();
    });

    it('turns the parent of a new sub-menu into a plain container', function () {
        $parent = menuEntry(['alias' => 'reports', 'url' => '/reports', 'route_name' => 'reports.index', 'permission' => ['reports.read'], 'external' => true]);
        menuEntry(['alias' => 'existing-child', 'parent_id' => $parent->id]);

        $this->actingAs($this->admin)
            ->post(route('module.store'), menuEntryPayload(['parent_id' => $parent->id, 'module_groups_id' => $this->otherGroup->id]))
            ->assertRedirect(route('module.index'));

        $child = Module::query()->where('alias', 'report')->firstOrFail();
        $parent->refresh();

        expect($child->parent_id)->toBe($parent->id)
            ->and($child->module_groups_id)->toBeNull()
            ->and($child->order)->toBe(2)
            ->and($parent->url)->toBeNull()
            ->and($parent->route_name)->toBeNull()
            ->and($parent->external)->toBeFalse()
            ->and($parent->permission?->getArrayCopy())->toBe([]);
    });

    it('stores an unchecked active switch as inactive', function () {
        $this->actingAs($this->admin)->post(route('module.store'), menuEntryPayload(['active' => null]));

        expect(Module::query()->where('alias', 'report')->firstOrFail()->active)->toBeFalse();
    });

    it('rejects an empty form with the required-field messages', function () {
        $this->actingAs($this->admin)
            ->post(route('module.store'), [])
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
                'label' => 'The label field is required.',
                'module_groups_id' => 'The module groups id field is required when parent id is not present.',
            ]);
    });

    it('refuses an alias another entry already uses', function () {
        menuEntry(['alias' => 'report'])->delete();

        $this->actingAs($this->admin)
            ->post(route('module.store'), menuEntryPayload(['name' => 'REPORT']))
            ->assertSessionHasErrors(['name' => 'Another module already uses the alias "report".']);

        expect(Module::withTrashed()->where('alias', 'report')->count())->toBe(1);
    });

    it('refuses a sub-menu as a parent and unknown permissions', function () {
        $parent = menuEntry(['alias' => 'reports']);
        $child = menuEntry(['alias' => 'daily', 'parent_id' => $parent->id]);

        $this->actingAs($this->admin)
            ->post(route('module.store'), menuEntryPayload(['parent_id' => $child->id, 'permission' => ['nope.read']]))
            ->assertSessionHasErrors(['parent_id' => 'The selected parent id is invalid.', 'permission.0' => 'The selected permission.0 is invalid.']);
    });
});

describe('edit', function () {
    it('renders the edit form without the entry among its parents', function () {
        $entry = menuEntry(['alias' => 'reports', 'label' => 'Reports', 'permission' => ['reports.read']]);
        $other = menuEntry(['alias' => 'audit', 'label' => 'Audit']);

        $this->actingAs($this->admin)
            ->get(route('module.edit', $entry->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Module::module/Edit')
                ->where('module.id', $entry->id)
                ->where('module.permission', ['reports.read'])
                ->where('parentOptions', [['id' => $other->id, 'label' => 'Audit']]));
    });

    it('returns 404 for a missing or archived entry', function (Closure $id) {
        $this->actingAs($this->admin)->get(route('module.edit', $id()))->assertNotFound();
    })->with([
        'missing' => [fn (): int => 999],
        'archived' => [fn (): int => tap(menuEntry())->delete()->id],
    ]);
});

describe('update', function () {
    it('updates an entry and keeps its place when it stays in its group', function () {
        $entry = menuEntry(['alias' => 'reports', 'order' => 3]);

        $this->actingAs($this->admin)
            ->put(route('module.update', $entry->id), menuEntryPayload(['name' => 'Reports', 'label' => 'all reports', 'external' => '1']))
            ->assertRedirect(route('module.index'))
            ->assertSessionHas('success', 'Module updated.');

        $entry->refresh();

        expect($entry->label)->toBe('All Reports')
            ->and($entry->order)->toBe(3)
            ->and($entry->external)->toBeTrue()
            ->and($entry->url)->toBe('/report');
    });

    it('moves an updated entry to the end of its new group', function () {
        $entry = menuEntry(['alias' => 'reports']);
        menuEntry(['alias' => 'audit-log', 'module_groups_id' => $this->otherGroup->id]);

        $this->actingAs($this->admin)->put(route('module.update', $entry->id), menuEntryPayload(['name' => 'reports', 'module_groups_id' => $this->otherGroup->id]));

        expect($entry->refresh()->module_groups_id)->toBe($this->otherGroup->id)
            ->and($entry->order)->toBe(2);
    });

    it('refuses to nest an entry under itself or a parent under another entry', function () {
        $entry = menuEntry(['alias' => 'reports']);
        menuEntry(['alias' => 'daily', 'parent_id' => $entry->id]);
        $other = menuEntry(['alias' => 'audit']);

        $this->actingAs($this->admin)
            ->put(route('module.update', $entry->id), menuEntryPayload(['name' => 'reports', 'parent_id' => $entry->id]))
            ->assertSessionHasErrors(['parent_id' => 'The selected parent id is invalid.']);

        $this->actingAs($this->admin)
            ->put(route('module.update', $entry->id), menuEntryPayload(['name' => 'reports', 'parent_id' => $other->id]))
            ->assertSessionHasErrors(['parent_id' => 'A module that has children cannot be placed under another module.']);

        expect($entry->refresh()->parent_id)->toBeNull();
    });

    it('writes an audit row for the change', function () {
        $entry = menuEntry();

        $this->actingAs($this->admin)->put(route('module.update', $entry->id), menuEntryPayload(['name' => $entry->name]));

        $this->assertDatabaseHas('operator_logs', ['event' => 'updated', 'subject_id' => $entry->id, 'operator_id' => $this->admin->id]);
    });
});

describe('destroy', function () {
    it('archives a live entry', function () {
        $entry = menuEntry();

        $this->actingAs($this->admin)->delete(route('module.destroy', $entry->id))->assertSessionHas('success', 'Module archived.');

        expect($entry->refresh()->trashed())->toBeTrue();
    });

    it('permanently deletes an archived entry', function () {
        $entry = menuEntry();
        $entry->delete();

        $this->actingAs($this->admin)->delete(route('module.destroy', $entry->id))->assertSessionHas('success', 'Module permanently deleted.');

        expect(Module::withTrashed()->find($entry->id))->toBeNull();
    });

    it('never permanently deletes a parent that still has sub-menus', function () {
        $parent = menuEntry();
        menuEntry(['parent_id' => $parent->id])->delete();
        $parent->delete();

        $this->actingAs($this->admin)
            ->delete(route('module.destroy', $parent->id))
            ->assertSessionHas('error', 'Cannot permanently delete a module that still has children.');

        expect(Module::withTrashed()->find($parent->id))->not->toBeNull();
    });
});

describe('restore', function () {
    it('brings an archived entry back', function () {
        $entry = menuEntry();
        $entry->delete();

        $this->actingAs($this->admin)->patch(route('module.restore', $entry->id))->assertSessionHas('success', 'Module restored.');

        expect($entry->refresh()->trashed())->toBeFalse();
    });

    it('returns 404 for a live entry', function () {
        $this->actingAs($this->admin)->patch(route('module.restore', menuEntry()->id))->assertNotFound();
    });
});
