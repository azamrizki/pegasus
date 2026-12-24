<?php

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\DeviceSessionService;
use App\Services\DisplayTimezoneService;
use App\Services\ImpersonationService;
use App\Services\PreferenceService;
use App\Services\SettingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Each "device" is a real row of the `sessions` table whose payload carries the guard's login key;
 * a request on that device sends the row id as its session cookie, so the auth middleware sees
 * exactly what a browser would.
 */
const SETTINGS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

const SETTINGS_SAFARI = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

/**
 * Insert a signed-in session row for the operator and return its id.
 */
function settingsDevice(Operator $operator, string $agent = SETTINGS_CHROME, int $secondsAgo = 0, ?Operator $impersonator = null): string
{
    $id = Str::random(40);
    $guard = Auth::guard('web');
    $impersonation = $impersonator === null ? [] : [
        ImpersonationService::SESSION_KEY => [
            'id' => $impersonator->id,
            'name' => $impersonator->fullname,
            'username' => $impersonator->username,
            'started_at' => time(),
            'password_hash' => null,
        ],
        'password_hash_web' => $guard->hashPasswordForCookie($operator->password),
    ];

    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $operator->id,
        'ip_address' => '10.0.0.'.random_int(2, 250),
        'user_agent' => $agent,
        'payload' => base64_encode((string) json_encode([
            '_token' => Str::random(40),
            $guard->getName() => $operator->id,
            ...$impersonation,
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

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route))->assertRedirect(route('auth.login'));
})->with([
    'profile' => ['get', 'settings.profile'],
    'updateProfile' => ['put', 'settings.profile.update'],
    'destroyAccount' => ['delete', 'settings.account.destroy'],
    'password' => ['get', 'settings.password'],
    'updatePassword' => ['put', 'settings.password.update'],
    'preferences' => ['get', 'settings.preferences.edit'],
    'updatePreferences' => ['put', 'settings.preferences'],
    'sessions' => ['get', 'settings.sessions'],
    'destroyOtherSessions' => ['delete', 'settings.sessions.destroy-others'],
]);

it('redirects /settings to the profile page', function () {
    $this->actingAs(Operator::factory()->create())
        ->get('/settings')
        ->assertRedirect('/settings/profile');
});

describe('profile', function () {
    it('shows the profile page under the settings header', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('settings.profile'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/Profile')
                ->where('canDeleteAccount', true)
                ->where('pageHeader.icon', 'tabler:settings')
                ->where('pageHeader.description', __('messages.settings.description')));
    });
});

describe('updateProfile', function () {
    it('updates the profile and audits the change', function () {
        $operator = Operator::factory()->create(['username' => 'jane']);

        $this->actingAs($operator)
            ->from(route('settings.profile'))
            ->put(route('settings.profile.update'), [
                'fullname' => '  Jane Doe ',
                'email' => 'jane@example.com',
                'phone' => '',
                'username' => 'hijack',
            ])
            ->assertRedirect(route('settings.profile'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $operator->refresh();
        expect($operator->fullname)->toBe('Jane Doe')
            ->and($operator->email)->toBe('jane@example.com')
            ->and($operator->phone)->toBeNull()
            ->and($operator->username)->toBe('jane')
            ->and(OperatorLog::query()->where('event', 'updated')->where('subject_id', $operator->id)->exists())->toBeTrue();
    });

    it('keeps the operator\'s own email valid and refuses another operator\'s', function () {
        $operator = Operator::factory()->create(['email' => 'me@example.com']);
        Operator::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($operator)
            ->put(route('settings.profile.update'), ['fullname' => 'Me', 'email' => 'me@example.com'])
            ->assertSessionHasNoErrors();

        $this->put(route('settings.profile.update'), ['fullname' => 'Me', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors('email');

        expect($operator->fresh()?->email)->toBe('me@example.com');
    });

    it('rejects an invalid profile form', function (array $payload, string $field) {
        $this->actingAs(Operator::factory()->create())
            ->put(route('settings.profile.update'), $payload)
            ->assertSessionHasErrors($field);
    })->with([
        'missing name' => [['fullname' => ''], 'fullname'],
        'name too short' => [['fullname' => 'J'], 'fullname'],
        'invalid email' => [['fullname' => 'Jane', 'email' => 'not-an-email'], 'email'],
        'phone too long' => [['fullname' => 'Jane', 'phone' => str_repeat('1', 26)], 'phone'],
    ]);
});

describe('destroyAccount', function () {
    it('deletes the operator\'s own account with the password and signs them out', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->delete(route('settings.account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('success');

        $this->assertGuest();
        expect($operator->fresh()?->trashed())->toBeTrue();
    });

    it('refuses to delete the account with a wrong password', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->delete(route('settings.account.destroy'), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->assertAuthenticatedAs($operator);
        expect($operator->fresh()?->trashed())->toBeFalse();
    });

    it('refuses to delete a protected account', function () {
        $operator = Operator::factory()->create(['can_delete' => false]);

        $this->actingAs($operator)
            ->get(route('settings.profile'))
            ->assertInertia(fn (Assert $page) => $page->where('canDeleteAccount', false));

        $this->delete(route('settings.account.destroy'), ['password' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertAuthenticatedAs($operator);
        expect($operator->fresh()?->trashed())->toBeFalse();
    });
});

describe('password', function () {
    it('shows the password page', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('settings.password'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/Password'));
    });
});

describe('updatePassword', function () {
    it('changes the password and keeps the operator signed in', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->from(route('settings.password'))
            ->put(route('settings.password.update'), [
                'current_password' => 'password',
                'password' => 'N3w-Passw0rd!long',
                'password_confirmation' => 'N3w-Passw0rd!long',
            ])
            ->assertRedirect(route('settings.password'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        expect(Hash::check('N3w-Passw0rd!long', (string) $operator->fresh()?->password))->toBeTrue();

        $this->get(route('settings.password'))->assertOk();
    });

    it('refuses a wrong current password or a mismatched confirmation', function (array $payload, string $field) {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->put(route('settings.password.update'), $payload)
            ->assertSessionHasErrors($field);

        expect(Hash::check('password', (string) $operator->fresh()?->password))->toBeTrue();
    })->with([
        'wrong current password' => [['current_password' => 'wrong', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'], 'current_password'],
        'mismatched confirmation' => [['current_password' => 'password', 'password' => 'secret-123', 'password_confirmation' => 'other-123'], 'password'],
        'missing new password' => [['current_password' => 'password'], 'password'],
    ]);
});

describe('preferences', function () {
    it('shows the preferences page with the theme choices', function () {
        $this->actingAs(Operator::factory()->create())
            ->get(route('settings.preferences.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/Preferences')
                ->where('themes', ['light', 'dark', 'system']));
    });

    it('sends the timezone choices: every identifier, the operator\'s own and the default it follows', function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        app(SettingService::class)->set(['timezone' => 'Asia/Makassar']);
        app(DisplayTimezoneService::class)->forget();

        $this->actingAs(Operator::factory()->create())
            ->get(route('settings.preferences.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('timezones', DateTimeZone::listIdentifiers())
                ->where('timezone', null)
                ->where('defaultTimezone', 'Asia/Makassar'));
    });
});

describe('updatePreferences', function () {
    beforeEach(function () {
        config(['app.locale' => 'id', 'app.supported_locales' => ['id', 'en']]);
    });

    it('stores the locale, applies it on the next page and refreshes the translations once prop', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->from(route('settings.profile'))
            ->put(route('settings.preferences'), ['locale' => 'en'])
            ->assertRedirect(route('settings.profile'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('locale', 'en');

        expect($operator->operatorPreferences()->where('key', 'locale')->value('value'))->toBe('en');

        /** The redirect's Inertia visit still holds the Indonesian catalog: the new key makes the server send English. */
        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
            'X-Inertia-Except-Once-Props' => 'translations.id',
        ])
            ->get(route('settings.profile'))
            ->assertOk()
            ->assertJsonPath('props.locale', 'en')
            ->assertJsonPath('props.translations.common.save', trans('messages.common.save', [], 'en'))
            ->assertJsonPath('props.userPreferences.locale', 'en');
    });

    it('stores the theme alone without touching the locale', function () {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->put(route('settings.preferences'), ['theme' => 'dark'])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('locale');

        expect($operator->operatorPreferences()->pluck('value', 'key')->all())->toBe(['theme' => 'dark']);
    });

    it('stores the display timezone on the account, and the next page shows times in it', function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');
        $operator = Operator::factory()->create(['last_login' => '2026-12-20 10:00:00']);

        $this->actingAs($operator)
            ->from(route('settings.preferences.edit'))
            ->put(route('settings.preferences'), ['timezone' => 'Asia/Tokyo'])
            ->assertRedirect(route('settings.preferences.edit'))
            ->assertSessionHasNoErrors();

        expect($operator->operatorPreferences()->where('key', 'timezone')->value('value'))->toBe('Asia/Tokyo')
            ->and($operator->fresh()->getRawOriginal('last_login'))->toBe('2026-12-20 10:00:00');

        $this->get(route('settings.preferences.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('timezone', 'Asia/Tokyo')
                ->where('auth.user.last_login', '2026-12-20 12:00:00'));
    });

    it('follows the default display timezone again when the timezone is sent empty', function () {
        config(['app.timezone' => 'Asia/Jakarta']);
        $operator = Operator::factory()->create();
        app(PreferenceService::class)->set($operator, 'timezone', 'Asia/Tokyo');

        $this->actingAs($operator)
            ->put(route('settings.preferences'), ['timezone' => ''])
            ->assertSessionHasNoErrors();

        expect($operator->operatorPreferences()->where('key', 'timezone')->exists())->toBeFalse();

        $this->get(route('settings.preferences.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('timezone', null)->where('defaultTimezone', 'Asia/Jakarta'));
    });

    it('refuses unknown values and an empty request', function (array $payload, string $field) {
        $operator = Operator::factory()->create();

        $this->actingAs($operator)
            ->put(route('settings.preferences'), $payload)
            ->assertSessionHasErrors($field);

        expect($operator->operatorPreferences()->count())->toBe(0);
    })->with([
        'unsupported locale' => [['locale' => 'fr'], 'locale'],
        'unknown theme' => [['theme' => 'neon'], 'theme'],
        'unknown timezone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
        'nothing sent' => [[], 'locale'],
    ]);
});

describe('sessions', function () {
    beforeEach(function () {
        config(['session.driver' => 'database']);
    });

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
});

describe('destroySession', function () {
    beforeEach(function () {
        config(['session.driver' => 'database']);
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

    it('refuses a wrong password and signs nothing out', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $laptop = settingsDevice($me, SETTINGS_SAFARI);
        $before = settingsSessionIds();

        onSettingsDevice($this, $current)->from(route('settings.sessions'))
            ->delete(route('settings.sessions.destroy', settingsSessionKey($laptop)), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

        expect(settingsSessionIds())->toBe($before);
    });

    it('returns 404 for another operator\'s session or a forged key, and 403 for the current one', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $theirs = settingsDevice(Operator::factory()->create());
        $before = settingsSessionIds();

        onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', settingsSessionKey($theirs)), ['current_password' => 'password'])->assertNotFound();
        onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', hash('sha256', 'forged')), ['current_password' => 'password'])->assertNotFound();
        onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', settingsSessionKey($current)), ['current_password' => 'password'])->assertForbidden();

        expect(settingsSessionIds())->toBe($before);
    });
});

describe('impersonation sessions', function () {
    beforeEach(function () {
        config(['session.driver' => 'database']);
    });

    it('flags the session a superadmin is signed in as the operator on', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $boss = settingsDevice($me, SETTINGS_SAFARI, 60, Operator::factory()->superadmin()->create());

        onSettingsDevice($this, $current)->get(route('settings.sessions'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('sessions.0.key', settingsSessionKey($current))
                ->where('sessions.0.impersonated', false)
                ->where('sessions.1.key', settingsSessionKey($boss))
                ->where('sessions.1.impersonated', true));
    });

    it('refuses to sign it out', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $boss = settingsDevice($me, SETTINGS_SAFARI, 0, Operator::factory()->superadmin()->create());

        onSettingsDevice($this, $current)->delete(route('settings.sessions.destroy', settingsSessionKey($boss)), ['current_password' => 'password'])->assertForbidden();

        expect(settingsSessionIds())->toContain($boss);
    });

    it('keeps it when the operator signs out every other device', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $laptop = settingsDevice($me, SETTINGS_SAFARI);
        $boss = settingsDevice($me, SETTINGS_SAFARI, 0, Operator::factory()->superadmin()->create());

        onSettingsDevice($this, $current)->from(route('settings.sessions'))
            ->delete(route('settings.sessions.destroy-others'), ['current_password' => 'password'])
            ->assertSessionHasNoErrors();

        expect(settingsSessionIds())->toEqualCanonicalizing([$current, $boss])
            ->and(settingsSessionIds())->not->toContain($laptop);

        onSettingsDevice($this, $boss)->get(route('settings.sessions'))->assertOk();
        $this->assertAuthenticatedAs($me->fresh());
    });
});

describe('destroyOtherSessions', function () {
    beforeEach(function () {
        config(['session.driver' => 'database']);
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

    it('refuses a wrong password and signs nothing out', function () {
        $me = Operator::factory()->create();
        $current = settingsDevice($me);
        $laptop = settingsDevice($me, SETTINGS_SAFARI);
        $before = settingsSessionIds();

        onSettingsDevice($this, $current)->from(route('settings.sessions'))
            ->delete(route('settings.sessions.destroy-others'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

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
});
