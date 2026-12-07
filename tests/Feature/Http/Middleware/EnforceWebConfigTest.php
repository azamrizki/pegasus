<?php

use App\Http\Middleware\EnforceWebConfig;
use App\Models\Operator;
use App\Services\SettingService;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(EnforceWebConfig::class)->group(function () {
        Route::get('/_test/page', fn () => 'page');
        Route::get('/_test/sign-in', fn () => 'sign-in')->name('auth.login');
        Route::get('/api/lang.json', fn () => 'catalogue');
    });
});

it('refuses a blacklisted address or range with 403', function () {
    app(SettingService::class)->set(['access_blacklist' => ['10.0.0.0/8']]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])->get('/_test/sign-in')->assertForbidden();
    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.5'])->get('/_test/sign-in')->assertOk();
});

it('refuses every address outside a non-empty access whitelist with 403', function () {
    app(SettingService::class)->set(['access_whitelist' => ['192.168.1.5']]);

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.6'])->get('/_test/page')->assertForbidden();
    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.5'])->get('/_test/page')->assertOk();
});

it('answers 503 during maintenance but keeps the sign-in routes open', function () {
    app(SettingService::class)->set(['maintenance' => true]);

    $this->get('/_test/sign-in')->assertOk();
    $this->actingAs(Operator::factory()->create())->get('/_test/page')->assertServiceUnavailable();
});

it('lets the maintenance whitelist through during maintenance', function () {
    app(SettingService::class)->set(['maintenance' => true, 'maintenance_whitelist' => ['203.0.113.7']]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get('/_test/page')->assertOk();
});

it('lets operators who may edit the web config through during maintenance', function () {
    app(SettingService::class)->set(['maintenance' => true]);
    $editor = Operator::factory()->withPermissions(['web-config.update'])->create();

    $this->actingAs($editor)->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])->get('/_test/page')->assertOk();
});

it('keeps the message catalogue open to a blacklisted address', function () {
    app(SettingService::class)->set(['access_blacklist' => ['10.0.0.0/8']]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])->get('/api/lang.json')->assertOk();
});
