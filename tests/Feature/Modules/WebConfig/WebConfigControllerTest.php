<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Models\Setting;
use App\Services\SettingService;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An operator holding exactly these permissions (through a role of his own).
 *
 * @param  list<string>  $permissions
 */
function webConfigActor(array $permissions = ['web-config.read', 'web-config.update']): Operator
{
    return Operator::factory()->withPermissions($permissions)->create();
}

describe('index', function () {
    it('renders the settings with the effective locale and timezone and the caller IP', function () {
        config(['app.locale' => 'en', 'app.timezone' => 'UTC']);
        app(SettingService::class)->set(['maintenance_whitelist' => ['203.0.113.7']]);

        $this->actingAs(webConfigActor(['web-config.read']))
            ->get(route('web-config.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('WebConfig::Index')
                ->has('pageHeader')
                ->where('config', [
                    'maintenance' => false,
                    'maintenance_whitelist' => ['203.0.113.7'],
                    'access_whitelist' => [],
                    'access_blacklist' => [],
                    'locale' => 'en',
                    'timezone' => 'UTC',
                ])
                ->where('clientIp', '127.0.0.1')
                ->where('timezones', DateTimeZone::listIdentifiers()));
    });

    it('sends the stored timezone over the configured one', function () {
        app(SettingService::class)->set(['timezone' => 'Asia/Makassar']);

        $this->actingAs(webConfigActor(['web-config.read']))
            ->get(route('web-config.index'))
            ->assertInertia(fn (Assert $page) => $page->where('config.timezone', 'Asia/Makassar'));
    });

    it('forbids an operator without web-config.read', function () {
        $this->actingAs(webConfigActor(['operator.read']))->get(route('web-config.index'))->assertForbidden();
    });

    it('sends guests to the sign-in page', function () {
        $this->get(route('web-config.index'))->assertRedirect(route('auth.login'));
    });
});

describe('update', function () {
    it('stores only the submitted keys, with the IP lists trimmed and de-duplicated', function () {
        $this->actingAs(webConfigActor())
            ->from(route('web-config.index'))
            ->put(route('web-config.update'), [
                'maintenance_whitelist' => [' 203.0.113.7 ', '203.0.113.7', '10.0.0.0/24', ''],
                'timezone' => 'Asia/Makassar',
            ])
            ->assertRedirect(route('web-config.index'))
            ->assertSessionHas('success', __('messages.webConfig.saved'));

        expect(app(SettingService::class)->all())->toMatchArray([
            'maintenance' => false,
            'maintenance_whitelist' => ['203.0.113.7', '10.0.0.0/24'],
            'timezone' => 'Asia/Makassar',
            'locale' => null,
        ]);
        $this->assertDatabaseCount('settings', 2);
    });

    it('switches maintenance on and off', function () {
        $actor = webConfigActor();

        $this->actingAs($actor)->put(route('web-config.update'), ['maintenance' => '1'])->assertSessionHasNoErrors();
        expect(app(SettingService::class)->get('maintenance'))->toBeTrue();

        $this->actingAs($actor)->put(route('web-config.update'), ['maintenance' => '0'])->assertSessionHasNoErrors();
        expect(app(SettingService::class)->get('maintenance'))->toBeFalse();
    });

    it('clears a list sent as an empty value', function () {
        app(SettingService::class)->set(['access_blacklist' => ['10.0.0.1']]);

        $this->actingAs(webConfigActor())
            ->put(route('web-config.update'), ['access_blacklist' => ''])
            ->assertSessionHasNoErrors();

        expect(app(SettingService::class)->get('access_blacklist'))->toBe([]);
    });

    it('accepts the JSON card the page sends: a boolean switch and an emptied list', function () {
        app(SettingService::class)->set(['maintenance' => true, 'maintenance_whitelist' => ['10.0.0.1']]);

        $this->actingAs(webConfigActor())
            ->from(route('web-config.index'))
            ->putJson(route('web-config.update'), ['maintenance' => false, 'maintenance_whitelist' => []])
            ->assertRedirect(route('web-config.index'));

        expect(app(SettingService::class)->all())->toMatchArray([
            'maintenance' => false,
            'maintenance_whitelist' => [],
        ]);
    });

    it('drops the cached settings so the next read sees the change', function () {
        $settings = app(SettingService::class);
        expect($settings->get('locale'))->toBeNull();

        $this->actingAs(webConfigActor())->put(route('web-config.update'), ['locale' => 'id'])->assertSessionHasNoErrors();

        expect($settings->get('locale'))->toBe('id');
    });

    it('audits every changed setting', function () {
        app(SettingService::class)->set(['maintenance' => false]);
        $actor = webConfigActor();

        $this->actingAs($actor)->put(route('web-config.update'), ['maintenance' => '1'])->assertSessionHasNoErrors();

        $log = OperatorLog::query()->where('event', 'updated')->where('subject_type', (new Setting)->getMorphClass())->sole();

        expect($log->operator_id)->toBe($actor->id)
            ->and($log->before?->getArrayCopy())->toMatchArray(['value' => false])
            ->and($log->after?->getArrayCopy())->toMatchArray(['value' => 'true']);
    });

    it('rejects entries that are not an IP address or CIDR range', function () {
        $this->actingAs(webConfigActor())
            ->putJson(route('web-config.update'), ['access_blacklist' => ['203.0.113.7', 'not-an-ip', '10.0.0.0/33']])
            ->assertJsonValidationErrors(['access_blacklist' => __('messages.webConfig.validation.invalidIp')]);

        $this->assertDatabaseCount('settings', 0);
    });

    it('rejects an unsupported locale and an unknown timezone', function () {
        $this->actingAs(webConfigActor())
            ->putJson(route('web-config.update'), ['locale' => 'fr', 'timezone' => 'Mars/Olympus', 'maintenance' => 'maybe'])
            ->assertJsonValidationErrors(['locale', 'timezone', 'maintenance']);
    });

    it('refuses a blacklist holding the caller IP', function () {
        $this->actingAs(webConfigActor())
            ->putJson(route('web-config.update'), ['access_blacklist' => ['127.0.0.0/8']])
            ->assertJsonValidationErrors(['access_blacklist' => __('messages.webConfig.validation.selfBlacklisted')]);

        expect(app(SettingService::class)->get('access_blacklist'))->toBe([]);
    });

    it('refuses an access whitelist that leaves the caller IP out', function () {
        $this->actingAs(webConfigActor())
            ->putJson(route('web-config.update'), ['access_whitelist' => ['203.0.113.7']])
            ->assertJsonValidationErrors(['access_whitelist' => __('messages.webConfig.validation.selfNotWhitelisted')]);

        expect(app(SettingService::class)->get('access_whitelist'))->toBe([]);
    });

    it('accepts an access whitelist that covers the caller IP', function () {
        $this->actingAs(webConfigActor())
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->put(route('web-config.update'), ['access_whitelist' => ['203.0.113.0/24'], 'access_blacklist' => ['10.0.0.0/8']])
            ->assertSessionHasNoErrors();

        expect(app(SettingService::class)->all())->toMatchArray([
            'access_whitelist' => ['203.0.113.0/24'],
            'access_blacklist' => ['10.0.0.0/8'],
        ]);
    });

    it('forbids an operator without web-config.update', function () {
        $this->actingAs(webConfigActor(['web-config.read']))
            ->put(route('web-config.update'), ['maintenance' => '1'])
            ->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
    });
});
