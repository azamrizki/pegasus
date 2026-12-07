<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Operator::factory()->superadmin()->create();
});

/**
 * A live menu group.
 *
 * @param  array<string, mixed>  $attributes
 */
function menuGroup(array $attributes = []): ModuleGroup
{
    $alias = $attributes['alias'] ?? fake()->unique()->slug(2);

    return ModuleGroup::query()->create(['alias' => $alias, 'label' => ucfirst((string) $alias), 'order' => 1, ...$attributes]);
}

it('refuses operators without the module-group permission', function () {
    $operator = Operator::factory()->withPermissions(['module.read'])->create();

    $this->actingAs($operator)->get(route('module-group.index'))->assertForbidden();
    $this->actingAs($operator)->post(route('module-group.store'), ['label' => 'Reports'])->assertForbidden();

    expect(ModuleGroup::query()->exists())->toBeFalse();
});

it('shows group changes in the cached sidebar menu', function () {
    $this->actingAs($this->admin)->getJson(route('api.modules'))->assertJsonCount(0, 'module_groups');

    $this->post(route('module-group.store'), ['label' => 'Reports', 'active' => '1']);
    $this->getJson(route('api.modules'))->assertJsonPath('module_groups.0.label', 'Reports');

    $id = ModuleGroup::query()->value('id');
    $this->delete(route('module-group.destroy', $id));
    $this->getJson(route('api.modules'))->assertJsonCount(0, 'module_groups');

    $this->patch(route('module-group.restore', $id));
    $this->getJson(route('api.modules'))->assertJsonCount(1, 'module_groups');
});

describe('index', function () {
    it('renders the index page', function () {
        $this->actingAs($this->admin)
            ->get(route('module-group.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Module::group/Index'));
    });
});

describe('table', function () {
    it('returns table rows with their count of top-level entries', function () {
        $group = menuGroup(['alias' => 'access', 'label' => 'Access']);
        $parent = Module::query()->create(['name' => 'access', 'alias' => 'access-root', 'label' => 'Access', 'module_groups_id' => $group->id]);
        Module::query()->create(['name' => 'operator', 'alias' => 'operator', 'label' => 'Operators', 'parent_id' => $parent->id]);
        menuGroup(['alias' => 'audit', 'label' => 'Audit', 'active' => false]);

        $this->actingAs($this->admin)
            ->getJson(route('module-group.table'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.modules_count', 1);
    });

    it('narrows the rows to the search or the status', function (array $query, string $alias) {
        menuGroup(['alias' => 'access', 'label' => 'Access']);
        menuGroup(['alias' => 'audit', 'label' => 'Audit', 'active' => false]);

        $this->actingAs($this->admin)
            ->getJson(route('module-group.table', $query))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.alias', $alias);
    })->with([
        'search' => [['search' => 'aud'], 'audit'],
        'active only' => [['active' => '1'], 'access'],
    ]);

    it('shows only archived groups in the archive', function () {
        menuGroup(['alias' => 'live']);
        menuGroup(['alias' => 'gone'])->delete();

        $this->actingAs($this->admin)
            ->getJson(route('module-group.table', ['archive' => '1']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.alias', 'gone');
    });

    it('reports the unfiltered row count only while a search or filter is active', function (array $query, ?int $unfiltered) {
        menuGroup(['alias' => 'access', 'label' => 'Access']);
        menuGroup(['alias' => 'audit', 'label' => 'Audit', 'active' => false]);
        menuGroup(['alias' => 'gone'])->delete();

        $this->actingAs($this->admin)
            ->getJson(route('module-group.table', $query))
            ->assertJsonPath('summary.unfiltered', $unfiltered);
    })->with([
        'no filter' => [[], null],
        'search' => [['search' => 'aud'], 2],
        'archive' => [['archive' => '1', 'active' => '1'], 1],
    ]);
});

describe('export', function () {
    it('exports the matching rows as CSV', function () {
        $group = menuGroup(['alias' => 'access', 'label' => 'Access', 'order' => 4]);
        Module::query()->create(['name' => 'operator', 'alias' => 'operator', 'label' => 'Operators', 'module_groups_id' => $group->id]);

        $response = $this->actingAs($this->admin)->get(route('module-group.export', ['format' => 'csv']));

        $response->assertOk()->assertDownload();
        $lines = array_map(str_getcsv(...), array_filter(explode("\n", str_replace("\r", '', ltrim($response->streamedContent(), "\u{FEFF}")))));

        expect($lines)->toBe([
            ['Label', 'Alias', 'Modules', 'Order', 'Active'],
            ['Access', 'access', '1', '4', 'Active'],
        ]);
    });
});

describe('store', function () {
    it('creates a group at the end of the menu', function () {
        menuGroup(['alias' => 'home']);

        $this->actingAs($this->admin)
            ->post(route('module-group.store'), ['label' => 'access control', 'active' => '1'])
            ->assertRedirect(route('module-group.index'))
            ->assertSessionHas('success', 'Module group created.');

        $group = ModuleGroup::query()->where('alias', 'access-control')->firstOrFail();

        expect($group->label)->toBe('Access Control')
            ->and($group->order)->toBe(2)
            ->and($group->active)->toBeTrue();
    });

    it('rejects an invalid label', function (array $payload, string $message) {
        menuGroup(['alias' => 'access'])->delete();

        $this->actingAs($this->admin)
            ->post(route('module-group.store'), $payload)
            ->assertSessionHasErrors(['label' => $message]);
    })->with([
        'missing' => [[], 'The label field is required.'],
        'without letters or digits' => [['label' => '!!!'], 'The label must contain letters or digits.'],
        'taken by an archived group' => [['label' => 'Access'], 'A group with this label already exists.'],
    ]);
});

describe('edit', function () {
    it('renders the edit form with the group', function () {
        $group = menuGroup(['alias' => 'access', 'label' => 'Access', 'order' => 3]);

        $this->actingAs($this->admin)
            ->get(route('module-group.edit', $group->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Module::group/Edit')
                ->where('group', ['id' => $group->id, 'alias' => 'access', 'label' => 'Access', 'active' => true]));
    });
});

describe('update', function () {
    it('renames a group, keeps its place and stores an unchecked switch as inactive', function () {
        $group = menuGroup(['alias' => 'access', 'label' => 'Access', 'order' => 3]);

        $this->actingAs($this->admin)
            ->put(route('module-group.update', $group->id), ['label' => 'Security'])
            ->assertRedirect(route('module-group.index'))
            ->assertSessionHas('success', 'Module group updated.');

        $group->refresh();
        expect($group->alias)->toBe('security')
            ->and($group->active)->toBeFalse()
            ->and($group->order)->toBe(3);
    });

    it('lets a group keep its own label but not take another one', function () {
        $group = menuGroup(['alias' => 'access', 'label' => 'Access']);
        menuGroup(['alias' => 'audit', 'label' => 'Audit']);

        $this->actingAs($this->admin);

        $this->put(route('module-group.update', $group->id), ['label' => 'Access', 'active' => '1'])->assertSessionHasNoErrors();
        $this->put(route('module-group.update', $group->id), ['label' => 'Audit'])->assertSessionHasErrors(['label' => 'A group with this label already exists.']);
    });
});

describe('destroy', function () {
    it('archives a live group', function () {
        $group = menuGroup();

        $this->actingAs($this->admin)->delete(route('module-group.destroy', $group->id))->assertSessionHas('success', 'Module group archived.');

        expect($group->refresh()->trashed())->toBeTrue();
    });

    it('permanently deletes an archived group', function () {
        $group = menuGroup();
        $group->delete();

        $this->actingAs($this->admin)->delete(route('module-group.destroy', $group->id))->assertSessionHas('success', 'Module group permanently deleted.');

        expect(ModuleGroup::withTrashed()->find($group->id))->toBeNull();
    });

    it('never permanently deletes a group that still holds entries', function () {
        $group = menuGroup();
        Module::query()->create(['name' => 'report', 'alias' => 'report', 'label' => 'Report', 'module_groups_id' => $group->id])->delete();
        $group->delete();

        $this->actingAs($this->admin)
            ->delete(route('module-group.destroy', $group->id))
            ->assertSessionHas('error', 'Cannot permanently delete a group that still has modules.');

        expect(ModuleGroup::withTrashed()->find($group->id))->not->toBeNull();
    });
});

describe('restore', function () {
    it('brings an archived group back', function () {
        $group = menuGroup();
        $group->delete();

        $this->actingAs($this->admin)->patch(route('module-group.restore', $group->id))->assertSessionHas('success', 'Module group restored.');

        expect($group->refresh()->trashed())->toBeFalse();
    });
});
