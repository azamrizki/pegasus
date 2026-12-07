<?php

use App\Models\Module;
use App\Models\Operator;
use App\Models\Permission;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->rbacService = app(RbacService::class);
});

it('lists the actor\'s own permissions as abilities', function () {
    Permission::findOrCreate('operator.delete');
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();

    expect($this->rbacService->abilities($actor))->toEqualCanonicalizing(['operator.read' => true, 'operator.update' => true])
        ->and($this->rbacService->abilities(null))->toBe([]);
});

it('gives a superadmin the whole permission catalogue', function () {
    Permission::findOrCreate('operator.read');
    Permission::findOrCreate('role.delete');
    $actor = Operator::factory()->superadmin()->create();

    expect(array_keys($this->rbacService->abilities($actor)))->toEqualCanonicalizing(['operator.read', 'role.delete'])
        ->and($this->rbacService->grantablePermissions($actor)->pluck('name')->all())->toBe(['operator.read', 'role.delete']);
});

it('limits grantable permissions to what the actor holds', function () {
    Permission::findOrCreate('role.delete');
    $actor = Operator::factory()->withPermissions(['operator.update', 'operator.read'])->create();

    expect($this->rbacService->grantablePermissions($actor)->pluck('name')->all())->toBe(['operator.read', 'operator.update'])
        ->and($this->rbacService->grantablePermissions(null))->toBeEmpty();
});

it('only lets the actor assign roles contained in its own permissions', function () {
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
    Role::factory()->withPermissions(['operator.read'])->create(['name' => 'viewer']);
    Role::factory()->withPermissions(['operator.read', 'operator.delete'])->create(['name' => 'manager']);
    Role::findOrCreate('superadmin');

    $names = $this->rbacService->assignableRoles($actor)->pluck('name')->all();

    expect($names)->toContain('viewer')
        ->not->toContain('manager')
        ->not->toContain('superadmin');
});

it('lets a superadmin assign every role, superadmin included', function () {
    $actor = Operator::factory()->superadmin()->create();
    Role::factory()->withPermissions(['operator.delete'])->create(['name' => 'manager']);

    expect($this->rbacService->assignableRoles($actor)->pluck('name')->all())->toContain('manager', 'superadmin');
});

it('decides whether the actor may manage a role', function () {
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
    $contained = Role::factory()->withPermissions(['operator.read'])->create();
    $wider = Role::factory()->withPermissions(['operator.read', 'operator.delete'])->create();
    $superadmin = Role::findOrCreate('superadmin');

    expect($this->rbacService->canManageRole($actor, $contained))->toBeTrue()
        ->and($this->rbacService->canManageRole($actor, $wider))->toBeFalse()
        ->and($this->rbacService->canManageRole($actor, $superadmin))->toBeFalse()
        ->and($this->rbacService->canManageRole(null, $contained))->toBeFalse()
        ->and($this->rbacService->canManageRole(Operator::factory()->superadmin()->create(), $wider))->toBeTrue();
});

it('decides whether the actor may manage an operator', function () {
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
    Role::factory()->withPermissions(['operator.read'])->create(['name' => 'viewer']);
    $viewer = Operator::factory()->withRole('viewer')->create();
    $superadmin = Operator::factory()->superadmin()->create();

    expect($this->rbacService->canManageOperator($actor, $viewer))->toBeTrue()
        ->and($this->rbacService->canManageOperator($actor, $superadmin))->toBeFalse()
        ->and($this->rbacService->canManageOperator(null, $viewer))->toBeFalse()
        ->and($this->rbacService->canManageOperator($superadmin, $actor))->toBeTrue();
});

it('refuses an operator holding a direct permission the actor cannot grant', function () {
    $actor = Operator::factory()->withPermissions(['operator.read', 'operator.update'])->create();
    $contained = Operator::factory()->withPermissions(['operator.read'])->create();
    $wider = Operator::factory()->withPermissions(['operator.delete'])->create();

    expect($this->rbacService->canManageOperator($actor, $contained))->toBeTrue()
        ->and($this->rbacService->canManageOperator($actor, $wider))->toBeFalse();
});

it('throws when the actor may not manage the role', function () {
    $actor = Operator::factory()->withPermissions(['operator.read'])->create();
    $wider = Role::factory()->withPermissions(['operator.delete'])->create();

    $this->rbacService->ensureCanManageRole($actor, $wider);
})->throws(AuthorizationException::class);

it('throws when the actor may not manage the operator', function () {
    $actor = Operator::factory()->withPermissions(['operator.read'])->create();
    $superadmin = Operator::factory()->superadmin()->create();

    $this->rbacService->ensureCanManageOperator($actor, $superadmin);
})->throws(AuthorizationException::class);

it('passes the ensure checks when the actor may manage the target', function () {
    $actor = Operator::factory()->withPermissions(['operator.read'])->create();
    $role = Role::factory()->withPermissions(['operator.read'])->create();
    $operator = Operator::factory()->withRole($role->name)->create();

    expect(fn () => $this->rbacService->ensureCanManageRole($actor, $role))->not->toThrow(AuthorizationException::class)
        ->and(fn () => $this->rbacService->ensureCanManageOperator($actor, $operator))->not->toThrow(AuthorizationException::class);
});

it('provisions the permission namespace of a routed module', function () {
    $superadmin = Role::findOrCreate('superadmin');
    $module = Module::query()->create(['name' => 'Reports', 'alias' => 'report', 'label' => 'Reports', 'url' => '/report']);

    expect($this->rbacService->provisionModulePermissions($module))->toBeTrue();

    $names = ['report.read', 'report.create', 'report.update', 'report.delete'];

    expect(Permission::query()->whereIn('name', $names)->count())->toBe(4)
        ->and($superadmin->fresh()->permissions->pluck('name')->all())->toEqualCanonicalizing($names)
        ->and($module->fresh()->permission?->getArrayCopy())->toBe(['report.read']);
});

it('skips provisioning for modules that own no route or declare permissions', function (array $attributes) {
    $module = Module::query()->create(['name' => 'Reports', 'alias' => 'report', 'label' => 'Reports', ...$attributes]);

    expect($this->rbacService->provisionModulePermissions($module))->toBeFalse()
        ->and(Permission::query()->where('name', 'like', 'report.%')->exists())->toBeFalse();
})->with([
    'container without url or route' => [[]],
    'external link' => [['url' => 'https://example.com', 'external' => true]],
    'permissions picked by hand' => [['url' => '/report', 'permission' => ['operator.read']]],
]);

it('requires two-factor when any role of the operator demands it', function () {
    $role = Role::factory()->requiresTwoFactor()->create();
    $enforced = Operator::factory()->withRole($role->name)->create();
    $free = Operator::factory()->withPermissions(['operator.read'])->create();

    expect($this->rbacService->requiresTwoFactor($enforced))->toBeTrue()
        ->and($this->rbacService->requiresTwoFactor($free))->toBeFalse();
});
