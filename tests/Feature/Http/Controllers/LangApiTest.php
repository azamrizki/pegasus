<?php

it('serves the message catalog of every supported locale to guests', function () {
    $response = $this->getJson(route('api.lang'))->assertOk();

    expect(array_keys($response->json()))->toBe(config('app.supported_locales'))
        ->and($response->json('en.common'))->toBe(trans('messages.common', [], 'en'))
        ->and($response->json('id.common'))->toBe(trans('messages.common', [], 'id'));
});
