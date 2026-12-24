<?php

use App\Models\Operator;
use App\Services\DeviceSessionService;
use App\Services\DisplayTimezoneService;
use App\Services\PreferenceService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Sessions are real rows of the `sessions` table: each "device" is a row whose
 * payload carries the guard's login key, and a request on that device sends
 * the row id as its session cookie. No actingAs(), so the auth middleware sees
 * exactly what a browser would.
 */
const DEVICE_SESSION_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

const DEVICE_SESSION_SAFARI = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
    config(['session.driver' => 'database']);

    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('/_test/sessions', fn (Request $request, DeviceSessionService $sessions) => $sessions->forRequest($request));
        Route::delete('/_test/sessions', function (Request $request, DeviceSessionService $sessions) {
            $sessions->revokeOthers($request, $request->string('password')->toString());

            return response()->noContent();
        });
        Route::delete('/_test/sessions/{key}', function (Request $request, DeviceSessionService $sessions, string $key) {
            $sessions->revoke($request, $key);

            return response()->noContent();
        });
    });
});

/**
 * Insert a signed-in session row for the operator and return its id.
 */
function deviceSession(Operator $operator, string $agent = DEVICE_SESSION_CHROME, int $secondsAgo = 0): string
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
 * Make the next request from the given device: its own browser, with only its
 * session cookie and, optionally, its remember cookie. JSON requests send
 * cookies only with credentials on.
 */
function onDevice(TestCase $test, ?string $sessionId, ?string $recaller = null): TestCase
{
    (function (): void {
        $this->defaultCookies = [];
    })->call($test);
    Auth::forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');

    $test->withCredentials();

    if ($sessionId !== null) {
        $test->withCookie(config('session.cookie'), $sessionId);
    }

    if ($recaller !== null) {
        $test->withCookie(Auth::guard('web')->getRecallerName(), $recaller);
    }

    return $test;
}

/**
 * The remember cookie value the guard would issue for the operator now.
 */
function rememberCookieFor(Operator $operator): string
{
    $operator->refresh();
    $guard = Auth::guard('web');

    expect($guard)->toBeInstanceOf(SessionGuard::class);

    return $operator->id.'|'.$operator->getRememberToken().'|'.$guard->hashPasswordForCookie($operator->getAuthPassword());
}

/**
 * Every session id in the table, sorted.
 *
 * @return list<string>
 */
function storedSessionIds(): array
{
    return DB::table('sessions')->orderBy('id')->pluck('id')->all();
}

it('lists only the operator\'s own sessions, newest first, with the agent parsed', function () {
    $me = Operator::factory()->create();
    $old = deviceSession($me, DEVICE_SESSION_SAFARI, 3600);
    $current = deviceSession($me, DEVICE_SESSION_CHROME, 60);
    deviceSession(Operator::factory()->create());
    $service = app(DeviceSessionService::class);

    $response = onDevice($this, $current)->getJson('/_test/sessions');

    $response->assertOk()->assertJsonCount(2);
    expect($response->json('0'))->toMatchArray(['key' => $service->key($current), 'browser' => 'Chrome', 'os' => 'Windows', 'is_current' => true])
        ->and($response->json('1'))->toMatchArray(['key' => $service->key($old), 'browser' => 'Safari', 'os' => 'iOS', 'is_current' => false, 'impersonated' => false])
        ->and(array_keys($response->json('1')))->toBe(['key', 'ip_address', 'browser', 'os', 'last_activity', 'is_current', 'impersonated'])
        ->and($response->json('1.last_activity'))->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/');
});

it('tells the last activity in the operator\'s display timezone', function () {
    $me = Operator::factory()->create();
    app(PreferenceService::class)->set($me, 'timezone', 'Asia/Tokyo');
    $old = deviceSession($me, DEVICE_SESSION_SAFARI, 3600);
    $current = deviceSession($me, DEVICE_SESSION_CHROME, 60);
    $stamp = (int) DB::table('sessions')->where('id', $old)->value('last_activity');
    app(DisplayTimezoneService::class)->forget();

    $response = onDevice($this, $current)->getJson('/_test/sessions')->assertOk();

    expect($response->json('1.last_activity'))->toBe(CarbonImmutable::createFromTimestamp($stamp, 'Asia/Tokyo')->format('Y-m-d H:i:s'));
});

it('never returns the raw session ids', function () {
    $me = Operator::factory()->create();
    $other = deviceSession($me, DEVICE_SESSION_SAFARI);
    $current = deviceSession($me);

    $content = onDevice($this, $current)->getJson('/_test/sessions')->assertOk()->getContent();

    expect($content)->not->toContain($current)
        ->and($content)->not->toContain($other);
});

it('returns no sessions when sessions are not stored in the database', function () {
    config(['session.driver' => 'array']);

    $sessions = app(DeviceSessionService::class)->forRequest(Request::create('/'));

    expect($sessions)->toBe([]);
});

it('rejects a request without a signed-in operator', function () {
    app(DeviceSessionService::class)->forRequest(Request::create('/'));
})->throws(AuthenticationException::class);

it('signs out one other device and leaves the rest signed in', function () {
    $me = Operator::factory()->create();
    $current = deviceSession($me);
    $laptop = deviceSession($me, DEVICE_SESSION_SAFARI);
    $tablet = deviceSession($me, DEVICE_SESSION_SAFARI);
    $key = app(DeviceSessionService::class)->key($laptop);

    onDevice($this, $current)->deleteJson("/_test/sessions/{$key}")->assertNoContent();

    expect(storedSessionIds())->toEqualCanonicalizing([$current, $tablet]);
    onDevice($this, $laptop)->getJson('/_test/sessions')->assertUnauthorized();
    onDevice($this, $tablet)->getJson('/_test/sessions')->assertOk();
});

it('returns 404 for a key that is not one of the operator\'s sessions', function (Closure $makeKey) {
    $me = Operator::factory()->create();
    $current = deviceSession($me);
    $theirs = deviceSession(Operator::factory()->create());
    $before = storedSessionIds();

    onDevice($this, $current)->deleteJson('/_test/sessions/'.$makeKey($theirs))->assertNotFound();

    expect(storedSessionIds())->toBe($before);
})->with([
    'another operator\'s session' => [fn (string $theirs) => app(DeviceSessionService::class)->key($theirs)],
    'a forged key' => [fn () => hash('sha256', 'forged')],
    'a raw session id' => [fn (string $theirs) => $theirs],
]);

it('returns 403 when revoking the current session one by one', function () {
    $me = Operator::factory()->create();
    $current = deviceSession($me);
    $key = app(DeviceSessionService::class)->key($current);

    onDevice($this, $current)->deleteJson("/_test/sessions/{$key}")->assertForbidden();

    expect(storedSessionIds())->toBe([$current]);
});

it('signs out every other device of the operator and keeps this one', function () {
    $me = Operator::factory()->create();
    $current = deviceSession($me);
    deviceSession($me, DEVICE_SESSION_SAFARI);
    deviceSession($me, DEVICE_SESSION_SAFARI);
    $strangers = deviceSession(Operator::factory()->create());

    onDevice($this, $current)->deleteJson('/_test/sessions', ['password' => 'password'])->assertNoContent();

    expect(storedSessionIds())->toEqualCanonicalizing([$current, $strangers]);
    onDevice($this, $current)->getJson('/_test/sessions')->assertOk();
    expect(Auth::id())->toBe($me->id);
});

it('voids the old remember cookie of a signed-out device and renews the current one', function () {
    $me = Operator::factory()->create(['remember_token' => Str::random(60)]);
    $oldCookie = rememberCookieFor($me);
    $current = deviceSession($me);
    $laptop = deviceSession($me, DEVICE_SESSION_SAFARI);
    $key = app(DeviceSessionService::class)->key($laptop);

    $response = onDevice($this, $current, $oldCookie)->deleteJson("/_test/sessions/{$key}");

    $response->assertNoContent()->assertCookie(Auth::guard('web')->getRecallerName());
    $newCookie = rememberCookieFor($me);
    expect($newCookie)->not->toBe($oldCookie);
    onDevice($this, $laptop, $oldCookie)->getJson('/_test/sessions')->assertUnauthorized();
    onDevice($this, null, $newCookie)->getJson('/_test/sessions')->assertOk();
});

it('voids old remember cookies when signing out every other device', function () {
    $me = Operator::factory()->create(['remember_token' => Str::random(60)]);
    $oldCookie = rememberCookieFor($me);
    $current = deviceSession($me);
    deviceSession($me, DEVICE_SESSION_SAFARI);

    onDevice($this, $current)->deleteJson('/_test/sessions', ['password' => 'password'])->assertNoContent();

    onDevice($this, null, $oldCookie)->getJson('/_test/sessions')->assertUnauthorized();
});

it('writes no audit rows for the remember token rotation', function () {
    $me = Operator::factory()->create();
    $current = deviceSession($me);
    $key = app(DeviceSessionService::class)->key(deviceSession($me, DEVICE_SESSION_SAFARI));

    onDevice($this, $current)->deleteJson("/_test/sessions/{$key}")->assertNoContent();

    $this->assertDatabaseMissing('operator_logs', ['event' => 'updated']);
});
