<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\DeviceSessionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Each "device" is a real row of the `sessions` table whose payload carries the guard's login key;
 * a request on that device sends the row id as its session cookie, so the auth middleware sees
 * exactly what a browser would.
 */
const SETTINGS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

const SETTINGS_SAFARI = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    config(['session.driver' => 'database']);
});

/**
 * Insert a signed-in session row for the operator and return its id.
 */
function settingsDevice(Operator $operator, string $agent = SETTINGS_CHROME, int $secondsAgo = 0): string
{
    $id = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $operator->id,
        'ip_address' => '10.0.0.'.random_int(2, 250),
        'user_agent' => $agent,
        'payload' => base64_encode((string) json_encode([
            '_token' => Str::random(40),
            Auth::guard('web')->getName() => $operator->id,
        ])),
        'last_activity' => time() - $secondsAgo,
    ]);

    return $id;
}

/**
 * Make the next request from the given device: its own browser, with only its session cookie.
 */
function onSettingsDevice(TestCase $test, ?string $sessionId): TestCase
{
    (function (): void {
        $this->defaultCookies = [];
    })->call($test);
    Auth::forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');

    if ($sessionId !== null) {
        $test->withCookie((string) config('session.cookie'), $sessionId);
    }

    return $test;
}

/**
 * The key the page uses for a session row.
 */
function settingsSessionKey(string $sessionId): string
{
    return app(DeviceSessionService::class)->key($sessionId);
}

/**
 * Every session id in the table, sorted.
 *
 * @return list<string>
 */
function settingsSessionIds(): array
{
    return DB::table('sessions')->orderBy('id')->pluck('id')->all();
}

it('lists the operator\'s own sessions and sign-in attempts', function () {
    $me = Operator::factory()->create();
    $phone = settingsDevice($me, SETTINGS_SAFARI, 3600);
    $current = settingsDevice($me);
    settingsDevice(Operator::factory()->create());
    OperatorLog::query()->create(['operator_id' => $me->id, 'ip' => '192.168.1.10', 'user_agent' => SETTINGS_CHROME, 'event' => 'login_failed', 'context' => ['reason' => 'invalid_password'], 'created_at' => now()]);

    onSettingsDevice($this, $current)->get(route('settings.sessions'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Sessions')
            ->has('sessions', 2)
            ->where('sessions.0.key', settingsSessionKey($current))
            ->where('sessions.0.is_current', true)
            ->where('sessions.1.key', settingsSessionKey($phone))
            ->where('sessions.1.os', 'iOS')
            ->has('loginHistory', 1)
            ->where('loginHistory.0.status', 'failed')
            ->where('loginHistory.0.reason', 'invalid_password'));
});

it('never sends raw session ids to the page', function () {
    $me = Operator::factory()->create();
    $other = settingsDevice($me, SETTINGS_SAFARI);
    $current = settingsDevice($me);

    $html = (string) onSettingsDevice($this, $current)->get(route('settings.sessions'))->assertOk()->getContent();

    expect($html)->not->toContain($current)
        ->not->toContain($other)
        ->toContain(settingsSessionKey($other));
});

it('signs out one other device with the password', function () {
    $me = Operator::factory()->create();
    $current = settingsDevice($me);
    $laptop = settingsDevice($me, SETTINGS_SAFARI);
    $tablet = settingsDevice($me, SETTINGS_SAFARI);

    onSettingsDevice($this, $current)->from(route('settings.sessions'))
        ->delete(route('settings.sessions.destroy', settingsSessionKey($laptop)), ['current_password' => 'password'])
        ->assertRedirect(route('settings.sessions'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(settingsSessionIds())->toEqualCanonicalizing([$current, $tablet]);
    onSettingsDevice($this, $laptop)->get(route('settings.sessions'))->assertRedirect(route('auth.login'));
});

it('signs out every other device and keeps this one', function () {
    $me = Operator::factory()->create();
    $current = settingsDevice($me);
    settingsDevice($me, SETTINGS_SAFARI);
    $stranger = settingsDevice(Operator::factory()->create());

    onSettingsDevice($this, $current)->from(route('settings.sessions'))
        ->delete(route('settings.sessions.destroy-others'), ['current_password' => 'password'])
        ->assertRedirect(route('settings.sessions'))
        ->assertSessionHasNoErrors();

    expect(settingsSessionIds())->toEqualCanonicalizing([$current, $stranger]);
    onSettingsDevice($this, $current)->get(route('settings.sessions'))->assertOk();
});

it('refuses a wrong password and deletes nothing', function (string $target) {
    $me = Operator::factory()->create();
    $current = settingsDevice($me);
    $laptop = settingsDevice($me, SETTINGS_SAFARI);
    $before = settingsSessionIds();
    $url = $target === 'one' ? route('settings.sessions.destroy', settingsSessionKey($laptop)) : route('settings.sessions.destroy-others');

    onSettingsDevice($this, $current)->from(route('settings.sessions'))
        ->delete($url, ['current_password' => 'wrong'])
        ->assertSessionHasErrors('current_password');

    expect(settingsSessionIds())->toBe($before);
})->with(['one', 'others']);

it('answers 404 for another operator\'s session or a forged key, and 403 for the current one', function () {
    $me = Operator::factory()->create();
    $current = settingsDevice($me);
    $theirs = settingsDevice(Operator::factory()->create());
    $before = settingsSessionIds();

    onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', settingsSessionKey($theirs)), ['current_password' => 'password'])->assertNotFound();
    onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', hash('sha256', 'forged')), ['current_password' => 'password'])->assertNotFound();
    onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', settingsSessionKey($current)), ['current_password' => 'password'])->assertForbidden();

    expect(settingsSessionIds())->toBe($before);
});

it('throttles signing devices out at six attempts a minute', function () {
    $me = Operator::factory()->create();
    $current = settingsDevice($me);

    foreach (range(1, 6) as $attempt) {
        onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy-others'), ['current_password' => 'wrong'])->assertRedirect();
    }

    onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy-others'), ['current_password' => 'wrong'])->assertTooManyRequests();
});
