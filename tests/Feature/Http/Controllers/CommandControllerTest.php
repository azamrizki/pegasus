<?php

use App\Models\Operator;
use App\Models\Role;
use Database\Seeders\ModuleSeeder;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function commandActor(array $permissions): Operator
{
    return Operator::factory()->withPermissions($permissions)->create(['username' => 'palette.actor', 'fullname' => 'Palette Actor']);
}

describe('search', function () {
    it('returns 401 to guests, as every /api route', function () {
        $this->getJson(route('api.command.search', ['q' => 'zed']))->assertUnauthorized();
        $this->get(route('api.command.search', ['q' => 'zed']))->assertUnauthorized();
    });

    it('shapes operator rows with initials, subtitle and the status badge of the table', function () {
        Operator::factory()->create(['username' => 'zed.active', 'fullname' => 'Zed Active', 'email' => 'zed@example.com']);
        Operator::factory()->blocked()->create(['username' => 'zed.blocked', 'fullname' => null, 'email' => null]);
        $inactive = Operator::factory()->inactive()->create(['username' => 'zed.inactive', 'fullname' => 'Zed Inactive', 'email' => null]);

        $response = $this->actingAs(commandActor(['operator.read', 'operator.update']))
            ->getJson(route('api.command.search', ['q' => 'zed']))
            ->assertOk()
            ->assertJsonCount(1, 'groups')
            ->assertJsonPath('groups.0.key', 'operator')
            ->assertJsonPath('groups.0.label', 'Operators')
            ->assertJsonCount(3, 'groups.0.items');

        expect($response->json('groups.0.items.0'))->toBe([
            'id' => Operator::query()->where('username', 'zed.active')->value('id'),
            'title' => 'zed.active',
            'subtitle' => 'Zed Active · zed@example.com',
            'url' => route('operator.edit', Operator::query()->where('username', 'zed.active')->value('id'), false),
            'initials' => 'ZA',
            'badge' => ['label' => 'Active', 'tone' => 'success'],
        ])
            ->and($response->json('groups.0.items.1.subtitle'))->toBeNull()
            ->and($response->json('groups.0.items.1.initials'))->toBe('Z')
            ->and($response->json('groups.0.items.1.badge'))->toBe(['label' => 'Blocked', 'tone' => 'warning'])
            ->and($response->json('groups.0.items.2.badge'))->toBe(['label' => 'Inactive', 'tone' => 'neutral'])
            ->and($response->json('groups.0.items.2.url'))->toBe(route('operator.edit', $inactive, false));
    });

    it('links operator rows to the searched list without operator.update', function () {
        Operator::factory()->create(['username' => 'zed.reader']);

        $this->actingAs(commandActor(['operator.read']))
            ->getJson(route('api.command.search', ['q' => 'zed.reader']))
            ->assertOk()
            ->assertJsonPath('groups.0.items.0.url', route('operator.index', ['search' => 'zed.reader'], false));
    });

    it('shapes role rows with their permission and operator counts', function () {
        $role = Role::factory()->withPermissions(['operator.read', 'role.read'])->create(['name' => 'zeta-auditor']);
        Operator::factory()->count(2)->create()->each(fn (Operator $operator) => $operator->assignRole($role));

        $this->actingAs(commandActor(['role.read', 'role.update']))
            ->getJson(route('api.command.search', ['q' => 'zeta']))
            ->assertOk()
            ->assertJsonPath('groups.0.key', 'role')
            ->assertJsonPath('groups.0.label', 'Roles')
            ->assertJsonPath('groups.0.items.0', [
                'id' => $role->id,
                'title' => 'zeta-auditor',
                'subtitle' => '2 permissions · 2 operators',
                'url' => route('role.edit', $role, false),
                'icon' => 'tabler:shield-lock',
            ]);
    });

    it('never links the superadmin role to its edit form', function () {
        Role::findOrCreate('superadmin');

        $this->actingAs(commandActor(['role.read', 'role.update']))
            ->getJson(route('api.command.search', ['q' => 'superadmin']))
            ->assertOk()
            ->assertJsonPath('groups.0.items.0.url', route('role.index', ['search' => 'superadmin'], false));
    });

    it('runs only the providers whose permission the operator holds', function (array $permissions, array $keys) {
        Operator::factory()->create(['username' => 'zed.operator']);
        Role::factory()->create(['name' => 'zed-role']);

        $response = $this->actingAs(commandActor($permissions))
            ->getJson(route('api.command.search', ['q' => 'zed']))
            ->assertOk();

        expect(array_column($response->json('groups'), 'key'))->toBe($keys);
    })->with([
        'none' => [['dashboard.read'], []],
        'operators only' => [['operator.read'], ['operator']],
        'roles only' => [['role.read'], ['role']],
        'both' => [['operator.read', 'role.read'], ['operator', 'role']],
    ]);

    it('searches every provider for a superadmin', function () {
        Operator::factory()->create(['username' => 'zed.operator']);
        Role::factory()->create(['name' => 'zed-role']);

        $response = $this->actingAs(Operator::factory()->superadmin()->create())
            ->getJson(route('api.command.search', ['q' => 'zed']))
            ->assertOk();

        expect(array_column($response->json('groups'), 'key'))->toBe(['operator', 'role']);
    });

    it('searches nothing below two characters', function (?string $term) {
        Operator::factory()->create(['username' => 'zed.operator']);

        $this->actingAs(commandActor(['operator.read']))
            ->getJson(route('api.command.search', ['q' => $term]))
            ->assertOk()
            ->assertExactJson(['groups' => []]);
    })->with(['missing' => [null], 'one character' => ['z'], 'spaces around one' => ['  z  ']]);

    it('limits every group to five rows and leaves empty groups out', function () {
        Operator::factory()->count(7)->sequence(fn ($sequence) => ['username' => "zed.many{$sequence->index}"])->create();

        $this->actingAs(commandActor(['operator.read', 'role.read']))
            ->getJson(route('api.command.search', ['q' => 'zed.many']))
            ->assertOk()
            ->assertJsonCount(1, 'groups')
            ->assertJsonCount(5, 'groups.0.items');
    });

    it('rejects a term over 100 characters', function () {
        $this->actingAs(commandActor(['operator.read']))
            ->getJson(route('api.command.search', ['q' => str_repeat('a', 101)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    });
});

describe('actions', function () {
    beforeEach(function () {
        $this->seed(ModuleSeeder::class);
    });

    it('returns 401 to guests', function () {
        $this->getJson(route('api.command.actions'))->assertUnauthorized();
    });

    it('offers "Add" only for the modules the operator may create in', function () {
        $this->actingAs(commandActor(['operator.read', 'operator.create', 'role.read']))
            ->getJson(route('api.command.actions'))
            ->assertOk()
            ->assertExactJson([
                ['label' => 'Add to Operators', 'url' => '/operator/create', 'icon' => 'tabler:users'],
            ]);
    });

    it('offers nothing without a create permission', function () {
        $this->actingAs(commandActor(['operator.read', 'role.read']))
            ->getJson(route('api.command.actions'))
            ->assertOk()
            ->assertExactJson([]);
    });

    it('skips the modules without a create route, even for a superadmin', function () {
        $response = $this->actingAs(Operator::factory()->superadmin()->create())
            ->getJson(route('api.command.actions'))
            ->assertOk();
        $urls = array_column($response->json(), 'url');

        expect($urls)->toContain('/operator/create', '/roles/create')
            ->and($urls)->each->toEndWith('/create')
            ->and(array_column($response->json(), 'label'))->toContain('Add to Roles');
    });
});
