<?php

use App\Services\SettingService;

it('lifts maintenance and clears the IP access lists', function () {
    $settings = app(SettingService::class);
    $settings->set(['maintenance' => true, 'access_whitelist' => ['203.0.113.7'], 'access_blacklist' => ['10.0.0.1']]);

    $this->artisan('web-config:reset')
        ->expectsOutputToContain('Maintenance is off and the IP access lists are cleared.')
        ->assertSuccessful();

    expect($settings->all())->toMatchArray([
        'maintenance' => false,
        'access_whitelist' => [],
        'access_blacklist' => [],
    ]);
});
