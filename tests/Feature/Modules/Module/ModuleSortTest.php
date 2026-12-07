<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Models\OperatorLog;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Operator::factory()->superadmin()->create();

    $this->home = ModuleGroup::query()->create(['alias' => 'home', 'label' => 'Home', 'order' => 1]);
    $this->access = ModuleGroup::query()->create(['alias' => 'access', 'label' => 'Access', 'order' => 2]);

    $this->dashboard = Module::query()->create(['name' => 'dashboard', 'alias' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'tabler:dashboard', 'module_groups_id' => $this->home->id, 'order' => 1]);
    $this->demo = Module::query()->create(['name' => 'demo', 'alias' => 'demo', 'label' => 'Demo', 'module_groups_id' => $this->home->id, 'order' => 2]);
    $this->root = Module::query()->create(['name' => 'access', 'alias' => 'access-root', 'label' => 'Access', 'module_groups_id' => $this->access->id, 'order' => 1]);
    $this->operator = Module::query()->create(['name' => 'operator', 'alias' => 'operator', 'label' => 'Operators', 'parent_id' => $this->root->id, 'order' => 1]);
    $this->role = Module::query()->create(['name' => 'role', 'alias' => 'role', 'label' => 'Roles', 'parent_id' => $this->root->id, 'order' => 2]);
});

it('renders the menu tree in its current order', function () {
    $this->actingAs($this->admin)
        ->get(route('module.sort'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Module::module/Sort')
            ->has('groups', 2)
            ->where('groups.0.label', 'Home')
            ->where('groups.0.modules.0', ['id' => $this->dashboard->id, 'label' => 'Dashboard', 'icon' => 'tabler:dashboard', 'children' => []])
            ->where('groups.1.modules.0.children', [
                ['id' => $this->operator->id, 'label' => 'Operators', 'icon' => null],
                ['id' => $this->role->id, 'label' => 'Roles', 'icon' => null],
            ]));
});

it('reorders the groups', function () {
    $this->actingAs($this->admin)
        ->from(route('module.sort'))
        ->patch(route('module.reorder'), ['scope' => 'group', 'ordered_ids' => [$this->access->id, $this->home->id]])
        ->assertRedirect(route('module.sort'))
        ->assertSessionHas('success', 'Order updated.');

    expect($this->access->refresh()->order)->toBe(1)
        ->and($this->home->refresh()->order)->toBe(2);
});

it('reorders the entries of one group and the sub-menus of one parent', function () {
    $this->actingAs($this->admin);

    $this->patch(route('module.reorder'), ['scope' => 'module', 'container_id' => $this->home->id, 'ordered_ids' => [$this->demo->id, $this->dashboard->id]])->assertSessionHasNoErrors();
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
    'a sub-menu among top-level entries' => [fn () => ['scope' => 'module', 'container_id' => $this->home->id, 'ordered_ids' => [$this->operator->id, $this->dashboard->id]]],
    'an entry of another group' => [fn () => ['scope' => 'module', 'container_id' => $this->access->id, 'ordered_ids' => [$this->dashboard->id, $this->root->id]]],
    'a top-level entry among sub-menus' => [fn () => ['scope' => 'child', 'container_id' => $this->root->id, 'ordered_ids' => [$this->dashboard->id, $this->operator->id]]],
    'an unknown group' => [fn () => ['scope' => 'group', 'ordered_ids' => [999, $this->home->id]]],
]);

it('validates the reorder request', function () {
    $this->actingAs($this->admin)
        ->patch(route('module.reorder'), ['scope' => 'module', 'ordered_ids' => []])
        ->assertSessionHasErrors(['container_id', 'ordered_ids']);
});

it('writes one audit row and refreshes the cached sidebar menu', function () {
    $this->actingAs($this->admin)->getJson(route('api.modules'))->assertJsonPath('module_groups.0.alias', 'home');

    $this->patch(route('module.reorder'), ['scope' => 'group', 'ordered_ids' => [$this->access->id, $this->home->id]]);

    $this->getJson(route('api.modules'))
        ->assertJsonPath('module_groups.0.alias', 'access')
        ->assertJsonPath('module_groups.0.order', 1);

    $logs = OperatorLog::query()->where('event', 'reordered')->get();
    expect($logs)->toHaveCount(1)
        ->and($logs[0]->context?->getArrayCopy())->toBe(['scope' => 'group', 'container_id' => null, 'ordered_ids' => [$this->access->id, $this->home->id]]);
});
