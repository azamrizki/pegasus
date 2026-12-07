<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Services\MenuService;
use Illuminate\Support\Facades\DB;

describe('modules', function () {
    it('returns 401 to guests', function () {
        $this->getJson(route('api.modules'))->assertUnauthorized();
    });

    it('serves the module groups and the module tree to an operator', function () {
        $group = ModuleGroup::query()->create(['alias' => 'system', 'label' => 'System', 'order' => 1]);
        $parent = Module::query()->create(['module_groups_id' => $group->id, 'name' => 'Access', 'alias' => 'access', 'label' => 'Access', 'order' => 1]);
        Module::query()->create(['parent_id' => $parent->id, 'module_groups_id' => $group->id, 'name' => 'Operators', 'alias' => 'operator', 'label' => 'Operators', 'url' => '/operator', 'permission' => ['operator.read'], 'order' => 1]);

        $this->actingAs(Operator::factory()->create())
            ->getJson(route('api.modules'))
            ->assertOk()
            ->assertJsonPath('module_groups.0.alias', 'system')
            ->assertJsonPath('modules.0.alias', 'access')
            ->assertJsonPath('modules.1.parent_id', $parent->id)
            ->assertJsonPath('modules.1.permission', ['operator.read'])
            ->assertJsonMissingPath('modules.0.created_at')
            ->assertJsonMissingPath('module_groups.0.created_at');
    });

    it('serves the cached tree until it is forgotten', function () {
        $operator = Operator::factory()->create();
        $this->actingAs($operator)->getJson(route('api.modules'))->assertJsonCount(0, 'module_groups');

        DB::table('module_groups')->insert(['alias' => 'system', 'label' => 'System']);
        $this->getJson(route('api.modules'))->assertJsonCount(0, 'module_groups');

        app(MenuService::class)->forget();
        $this->getJson(route('api.modules'))->assertJsonCount(1, 'module_groups');
    });

    it('drops the cached tree when a menu group is saved', function () {
        $operator = Operator::factory()->create();
        $this->actingAs($operator)->getJson(route('api.modules'))->assertJsonCount(0, 'module_groups');

        ModuleGroup::query()->create(['alias' => 'system', 'label' => 'System']);

        $this->getJson(route('api.modules'))->assertJsonCount(1, 'module_groups');
    });
});

describe('lang', function () {
    it('serves the message catalog of every supported locale to guests', function () {
        $response = $this->getJson(route('api.lang'))->assertOk();

        expect(array_keys($response->json()))->toBe(config('app.supported_locales'))
            ->and($response->json('en.common'))->toBe(trans('messages.common', [], 'en'))
            ->and($response->json('id.common'))->toBe(trans('messages.common', [], 'id'));
    });
});
